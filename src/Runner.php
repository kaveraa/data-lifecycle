<?php

declare(strict_types=1);

namespace Kaveraa\DataLifecycle;

use Kaveraa\DataLifecycle\Event\SubjectAnonymised;
use Kaveraa\DataLifecycle\Event\SubjectDeleted;
use Kaveraa\DataLifecycle\Event\SubjectDisabled;
use Kaveraa\DataLifecycle\Event\SubjectWarned;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Plays the three steps of a policy: warn, disable, erase.
 */
final class Runner
{
    public function __construct(
        private readonly Driver $driver,
        private readonly ClockInterface $clock,
        private readonly Anonymiser $anonymiser = new Anonymiser(),
        private readonly ?EventDispatcherInterface $events = null,
    ) {
    }

    /**
     * @param iterable<Policy> $policies
     */
    public function runAll(iterable $policies, RunOptions $options = new RunOptions()): Report
    {
        $report = new Report($options->dryRun, $options->samples);

        foreach ($policies as $policy) {
            $report->merge($this->run($policy, $options));
        }

        return $report;
    }

    public function run(Policy $policy, RunOptions $options = new RunOptions()): Report
    {
        $now = $this->clock->now();
        $report = new Report($options->dryRun, $options->samples);

        if ($options->plays(Step::Warn)) {
            $this->warn($policy, $options, $report, $now);
        }

        if ($options->plays(Step::Disable) && $policy->hasDisableStep()) {
            $this->disable($policy, $options, $report, $now);
        }

        if ($options->plays(Step::Erase)) {
            $this->erase($policy, $options, $report, $now);
        }

        return $report;
    }


    private function warn(Policy $policy, RunOptions $options, Report $report, \DateTimeImmutable $now): void
    {
        // From the last reminder down: a late row gets one reminder per run, never all at once.
        foreach (array_reverse(array_keys($policy->warnBefore)) as $index) {
            $cutoff = $policy->warnCutoff($index, $now);

            if ($cutoff === null) {
                continue;
            }

            $this->apply($policy, new Selection(Step::Warn, $cutoff, $index, $options->limit), $options, $report, function (Subject $subject) use ($policy, $index, $now): object {
                $this->driver->markWarned($policy, $subject, $index, $now);

                $since = $subject->date($policy->fields->since);

                return new SubjectWarned($policy, $subject, $index, $policy->dueAt($since ?? $now, $now));
            });
        }
    }

    private function disable(Policy $policy, RunOptions $options, Report $report, \DateTimeImmutable $now): void
    {
        $selection = new Selection(Step::Disable, $policy->disableCutoff($now), limit: $options->limit, warnedBy: $policy->warnedCutoff($now));

        $this->apply($policy, $selection, $options, $report, function (Subject $subject) use ($policy, $now): object {
            $this->driver->disable($policy, $subject, $now);

            return new SubjectDisabled($policy, $subject, $now, $policy->grace?->add($now));
        });
    }

    private function erase(Policy $policy, RunOptions $options, Report $report, \DateTimeImmutable $now): void
    {
        $warnedBy = $policy->hasDisableStep() ? null : $policy->warnedCutoff($now);
        $selection = new Selection(Step::Erase, $policy->eraseCutoff($now), limit: $options->limit, warnedBy: $warnedBy);

        $this->apply($policy, $selection, $options, $report, fn (Subject $subject): object => $this->erasing($policy, $subject, $now));
    }

    /**
     * Writes the whole batch, in one transaction when the driver can, then
     * sends the events: a listener never hears about a write that was rolled back.
     *
     * @param callable(Subject): object $write writes one row and returns its event
     */
    private function apply(Policy $policy, Selection $selection, RunOptions $options, Report $report, callable $write): void
    {
        $subjects = [];

        foreach ($this->driver->candidates($policy, $selection) as $subject) {
            $report->add($policy, $selection->step, $subject);
            $subjects[] = $subject;
        }

        if ($options->dryRun || $subjects === []) {
            return;
        }

        $events = [];

        $writes = function () use ($subjects, $write, &$events): void {
            foreach ($subjects as $subject) {
                $events[] = $write($subject);
            }
        };

        $this->driver instanceof Transactional ? $this->driver->transaction($policy, $writes) : $writes();

        // A failing listener must not keep the others from hearing about rows already written.
        $failure = null;

        foreach ($events as $event) {
            try {
                $this->dispatch($event);
            } catch (\Throwable $error) {
                $failure ??= $error;
            }
        }

        if ($failure !== null) {
            throw $failure;
        }
    }

    /**
     * Applies the ending of the policy to one row: delete or anonymise.
     */
    public function eraseSubject(Policy $policy, Subject $subject, \DateTimeImmutable $now): void
    {
        $this->dispatch($this->erasing($policy, $subject, $now));
    }

    private function erasing(Policy $policy, Subject $subject, \DateTimeImmutable $now): object
    {
        if ($policy->ending === Ending::Delete) {
            $this->driver->delete($policy, $subject);

            return new SubjectDeleted($policy, $subject, $now);
        }

        $values = $this->anonymiser->values($policy, $subject);

        $this->driver->anonymise($policy, $subject, $values, $now);

        return new SubjectAnonymised($policy, $subject, $values, $now);
    }

    private function dispatch(object $event): void
    {
        $this->events?->dispatch($event);
    }
}
