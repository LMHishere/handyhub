<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-04 08:00:00');
        $this->provider = User::factory()->provider()->create();
    }

    public function test_provider_saves_working_days_and_hours_and_keeps_days_off(): void
    {
        $this->provider->update(['availability' => [...User::DEFAULT_AVAILABILITY, 'blockedDates' => ['2027-02-01']]]);

        $this->actingAs($this->provider)
            ->put(route('provider.availability.update'), ['days' => ['6', '1'], 'start' => '08:00', 'end' => '12:30', 'slot_minutes' => '30'])
            ->assertSessionHas('status', 'Working hours saved.');

        $this->assertSame(
            ['days' => [1, 6], 'start' => '08:00', 'end' => '12:30', 'slotMinutes' => 30, 'blockedDates' => ['2027-02-01']],
            $this->provider->refresh()->availability,
        );
    }

    public function test_no_working_days_is_allowed_with_a_warning(): void
    {
        $this->actingAs($this->provider)
            ->put(route('provider.availability.update'), ['start' => '09:00', 'end' => '17:00', 'slot_minutes' => '60'])
            ->assertSessionHas('status', 'Saved. You have no working days, so customers cannot book you.');

        $this->assertSame([], $this->provider->refresh()->availability['days']);
    }

    public function test_end_must_be_after_start_and_slot_length_from_the_list(): void
    {
        $this->actingAs($this->provider)
            ->put(route('provider.availability.update'), ['days' => [1, 9], 'start' => '17:00', 'end' => '09:00', 'slot_minutes' => '45'])
            ->assertSessionHasErrors(['end' => 'End time must be after start time.', 'slot_minutes', 'days.1']);

        $this->assertSame(User::DEFAULT_AVAILABILITY, $this->provider->refresh()->availability);
    }

    public function test_blocking_a_date_warns_about_open_bookings_that_day(): void
    {
        $service = Service::factory()->for($this->provider, 'provider')->create();
        Booking::factory()->for($service)->create(['date' => '2027-01-06']);

        $this->actingAs($this->provider)
            ->post(route('provider.availability.block'), ['date' => '2027-01-06'])
            ->assertSessionHas('status', 'Date blocked. Note: you still have 1 booking that day.');
        $this->actingAs($this->provider)
            ->post(route('provider.availability.block'), ['date' => '2027-01-06'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['2027-01-06'], $this->provider->refresh()->availability['blockedDates']);
        $this->assertSame([], $this->provider->slotsFor('2027-01-06', 60));
    }

    public function test_past_dates_cannot_be_blocked_and_days_off_can_be_removed(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.availability.block'), ['date' => '2027-01-01'])
            ->assertSessionHasErrors(['date' => 'Pick today or a future date.']);

        $this->provider->update(['availability' => [...User::DEFAULT_AVAILABILITY, 'blockedDates' => ['2027-01-06', '2027-01-07']]]);

        $this->actingAs($this->provider)
            ->delete(route('provider.availability.unblock', '2027-01-06'))
            ->assertSessionHas('status', 'Day off removed.');

        $this->assertSame(['2027-01-07'], $this->provider->refresh()->availability['blockedDates']);
    }

    public function test_page_shows_days_off_and_the_seven_day_preview(): void
    {
        $this->provider->update(['availability' => [...User::DEFAULT_AVAILABILITY, 'blockedDates' => ['2027-01-05', '2026-12-01']]]);

        $this->actingAs($this->provider)
            ->get(route('provider.availability.edit'))
            ->assertOk()
            ->assertSee('Tue, Jan 5, 2027')
            ->assertDontSee('Dec 1, 2026')
            ->assertSeeInOrder(['Mon, Jan 4, 2027', '8 of 8 slots free', 'Tue, Jan 5, 2027', 'Closed'])
            ->assertSeeInOrder(['Sat, Jan 9, 2027', 'Closed']);
    }
}
