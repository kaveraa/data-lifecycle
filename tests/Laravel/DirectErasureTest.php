<?php

declare(strict_types=1);

namespace Kaveraa\DataLifecycle\Tests\Laravel;

use Illuminate\Support\Facades\DB;
use Kaveraa\DataLifecycle\Step;
use Kaveraa\DataLifecycle\Tests\Laravel\Fixtures\Member;
use Kaveraa\DataLifecycle\Tests\Laravel\Fixtures\Secret;
use Kaveraa\DataLifecycle\Tests\Laravel\Fixtures\Ticket;

/**
 * Two policies without a disable step: direct anonymisation on one side,
 * permanent deletion on the other.
 */
final class DirectErasureTest extends TestCase
{
    protected function subjects(): array
    {
        return parent::subjects() + [
            Secret::class => ['keep_for' => '2 years', 'anonymise' => ['email' => 'redact']],
        ];
    }

    public function test_anonymisation_goes_through_the_model_casts(): void
    {
        $this->app->make('config')->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));

        $secret = Secret::query()->create(['email' => 'eve@example.test', 'last_active_at' => '2024-01-01 00:00:00']);

        $this->moveTo('2026-06-01 09:00:00');
        $this->lifecycle()->runFor(Secret::class);

        self::assertSame('[removed]', Secret::query()->findOrFail($secret->id)->email);
    }

    public function test_a_row_already_in_the_trash_is_still_removed(): void
    {
        $ticket = Ticket::query()->create(['label' => 'Billet jeté', 'last_active_at' => '2024-01-01 00:00:00']);
        $ticket->delete();

        $this->moveTo('2025-06-01 09:00:00');

        self::assertSame(1, $this->lifecycle()->runFor(Ticket::class)->countFor(Ticket::class, Step::Erase));
        self::assertNull(DB::table('tickets')->find($ticket->id));
    }

    public function test_a_policy_without_a_disable_step_anonymises_straight_away(): void
    {
        $member = Member::query()->create([
            'email' => 'dominique@example.test',
            'last_active_at' => '2024-01-01 00:00:00',
        ]);

        // One year before the deadline: nothing.
        $this->moveTo('2025-02-01 09:00:00');
        self::assertSame(0, $this->lifecycle()->runFor(Member::class)->total());

        // Two years passed: anonymisation, without going through the disable step.
        $this->moveTo('2026-02-01 09:00:00');
        $report = $this->lifecycle()->runFor(Member::class);

        self::assertSame(0, $report->countFor(Member::class, Step::Disable));
        self::assertSame(1, $report->countFor(Member::class, Step::Erase));

        $row = DB::table('members')->find($member->id);
        self::assertSame('anonymous-' . $member->id . '@anonymous.invalid', $row->email);
        self::assertNotNull($row->anonymised_at);

        // A second time: the row is no longer a candidate.
        self::assertSame(0, $this->lifecycle()->runFor(Member::class)->total());
    }

    public function test_a_then_delete_policy_read_from_attributes_removes_the_row(): void
    {
        $ticket = Ticket::query()->create([
            'label' => 'Ancien billet',
            'last_active_at' => '2024-01-01 00:00:00',
        ]);

        $this->moveTo('2024-06-01 09:00:00');
        self::assertSame(0, $this->lifecycle()->runFor(Ticket::class)->total());

        $this->moveTo('2025-06-01 09:00:00');
        $report = $this->lifecycle()->runFor(Ticket::class);

        self::assertSame(1, $report->countFor(Ticket::class, Step::Erase));

        // force: true, so the row really goes away, trash included.
        self::assertSame(0, Ticket::query()->withTrashed()->count());
        self::assertNull(DB::table('tickets')->find($ticket->id));
    }
}
