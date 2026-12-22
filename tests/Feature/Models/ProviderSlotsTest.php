<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderSlotsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A Monday after the frozen "now".
     */
    private const MONDAY = '2027-01-04';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01 08:00:00');
    }

    /**
     * @param  list<array{time: string, available: bool}>  $slots
     * @return list<string>
     */
    private function availableTimes(array $slots): array
    {
        return collect($slots)->where('available', true)->pluck('time')->values()->all();
    }

    public function test_working_day_has_hourly_slots_from_start_to_end(): void
    {
        $provider = User::factory()->provider()->create();

        $slots = $provider->slotsFor(self::MONDAY, 60);

        $this->assertSame(
            ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'],
            array_column($slots, 'time'),
        );
        $this->assertCount(8, $this->availableTimes($slots));
    }

    public function test_longer_jobs_must_finish_before_closing_time(): void
    {
        $provider = User::factory()->provider()->create();

        $times = array_column($provider->slotsFor(self::MONDAY, 90), 'time');

        $this->assertSame('15:00', end($times));
    }

    public function test_days_off_blocked_dates_and_past_dates_have_no_slots(): void
    {
        $provider = User::factory()->provider()->create([
            'availability' => [...User::DEFAULT_AVAILABILITY, 'blockedDates' => [self::MONDAY]],
        ]);

        $this->assertSame([], $provider->slotsFor('2027-01-03', 60), 'Sunday is a day off');
        $this->assertSame([], $provider->slotsFor(self::MONDAY, 60), 'blocked date');
        $this->assertSame([], $provider->slotsFor('2026-12-28', 60), 'past Monday');
        $this->assertSame([], $provider->slotsFor('not-a-date', 60));
    }

    public function test_customers_have_no_slots(): void
    {
        $this->assertSame([], User::factory()->create()->slotsFor(self::MONDAY, 60));
    }

    public function test_pending_and_accepted_bookings_take_every_slot_they_overlap(): void
    {
        $provider = User::factory()->provider()->create();
        $twoHours = Service::factory()->for($provider, 'provider')->create(['duration' => 120]);
        $oneHour = Service::factory()->for($provider, 'provider')->create(['duration' => 60]);
        Booking::factory()->for($twoHours)->create(['date' => self::MONDAY, 'time' => '10:00']);
        Booking::factory()->accepted()->for($oneHour)->create(['date' => self::MONDAY, 'time' => '15:00']);

        $this->assertSame(
            ['09:00', '12:00', '13:00', '14:00', '16:00'],
            $this->availableTimes($provider->slotsFor(self::MONDAY, 60)),
        );
    }

    public function test_rejected_and_cancelled_bookings_free_their_slot(): void
    {
        $provider = User::factory()->provider()->create();
        $service = Service::factory()->for($provider, 'provider')->create(['duration' => 60]);
        Booking::factory()->rejected()->for($service)->create(['date' => self::MONDAY, 'time' => '10:00']);
        Booking::factory()->cancelled()->for($service)->create(['date' => self::MONDAY, 'time' => '11:00']);

        $this->assertCount(8, $this->availableTimes($provider->slotsFor(self::MONDAY, 60)));
    }

    public function test_times_that_already_started_today_are_unavailable(): void
    {
        $this->travelTo(self::MONDAY.' 11:30:00');
        $provider = User::factory()->provider()->create();

        $this->assertSame(
            ['12:00', '13:00', '14:00', '15:00', '16:00'],
            $this->availableTimes($provider->slotsFor(self::MONDAY, 60)),
        );
    }
}
