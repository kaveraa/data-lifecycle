<?php

declare(strict_types=1);

namespace Kaveraa\DataLifecycle\Laravel\Middleware;

use Closure;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Kaveraa\DataLifecycle\PolicyRegistry;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * The activity signal: updates the last sign of life, at most once every N
 * minutes. Writing on every request would be unacceptable.
 */
final class TrackActivity
{
    public function __construct(
        private readonly PolicyRegistry $policies,
        private readonly ClockInterface $clock,
        private readonly int $throttle = 15,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->touch($request->user());

        return $next($request);
    }

    /**
     * Nobody is logged in: we do nothing at all.
     */
    private function touch(mixed $user): void
    {
        // A window of zero turns the signal off: it is the switch of the setting.
        if ($this->throttle <= 0) {
            return;
        }

        if (!$user instanceof Model) {
            return;
        }

        $policy = $this->policies->for($user);

        if ($policy === null) {
            return;
        }

        $fields = $policy->fields;
        $now = $this->clock->now();

        // The value is already loaded: we decide without querying the database.
        if (!$this->isStale($user->getAttribute($fields->since), $now)) {
            return;
        }

        $values = [$fields->since => $now];

        // A person who comes back starts the reminders over, or the next ones would be skipped.
        if ($policy->warnBefore !== [] && (int) $user->getAttribute($fields->warnStage) > 0) {
            $values[$fields->warnStage] = 0;
            $values[$fields->warnedAt] = null;
        }

        $user->newModelQuery()->toBase()
            ->where($user->getKeyName(), '=', $user->getKey())
            ->update($values);

        // No save(): updated_at must not change.
        $user->forceFill($values);
        $user->syncOriginal();
    }

    private function isStale(mixed $last, DateTimeImmutable $now): bool
    {
        $moment = $this->toDate($last);

        if ($moment === null) {
            return true;
        }

        return $moment <= $now->sub(new DateInterval('PT' . $this->throttle . 'M'));
    }

    private function toDate(mixed $value): ?DateTimeImmutable
    {
        if ($value instanceof DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (is_string($value) && $value !== '') {
            return new DateTimeImmutable($value);
        }

        if (is_int($value)) {
            return (new DateTimeImmutable())->setTimestamp($value);
        }

        return null;
    }
}
