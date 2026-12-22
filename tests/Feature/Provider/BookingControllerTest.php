<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = User::factory()->provider()->create();
        $this->service = Service::factory()->for($this->provider, 'provider')->create();
    }

    public function test_requests_are_the_default_list_and_hide_the_customer_phone(): void
    {
        Booking::factory()->for($this->service)->create(['phone' => '011 222 333', 'notes' => 'Ring twice']);
        Booking::factory()->accepted()->for($this->service)->create(['phone' => '099 888 777']);
        Booking::factory()->create(['notes' => 'Other provider']);

        $this->actingAs($this->provider)
            ->get(route('provider.bookings.index'))
            ->assertOk()
            ->assertSee('Ring twice')
            ->assertDontSee('011 222 333')
            ->assertDontSee('099 888 777')
            ->assertDontSee('Other provider');

        $this->get(route('provider.bookings.index', ['filter' => 'accepted']))
            ->assertSee('099 888 777')
            ->assertSee('Mark completed');
    }

    public function test_map_button_carries_the_pinned_location(): void
    {
        Booking::factory()->withExactLocation()->for($this->service)->create(['location' => 'Near the market']);

        $this->actingAs($this->provider)
            ->get(route('provider.bookings.index'))
            ->assertSee('data-query="11.556400,104.928200"', false)
            ->assertSee('data-exact="1"', false)
            ->assertSee('id="map-dialog"', false);
    }

    public function test_provider_accepts_rejects_completes_and_cancels(): void
    {
        $toAccept = Booking::factory()->for($this->service)->create();
        $toReject = Booking::factory()->for($this->service)->create();
        $toComplete = Booking::factory()->accepted()->for($this->service)->create();
        $toCancel = Booking::factory()->accepted()->for($this->service)->create();

        $this->actingAs($this->provider);
        $this->patch(route('provider.bookings.update', $toAccept), ['status' => 'accepted'])
            ->assertSessionHas('status', 'Booking accepted. The customer can now see your phone number.');
        $this->patch(route('provider.bookings.update', $toReject), ['status' => 'rejected'])->assertSessionHasNoErrors();
        $this->patch(route('provider.bookings.update', $toComplete), ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->patch(route('provider.bookings.update', $toCancel), ['status' => 'cancelled'])->assertSessionHasNoErrors();

        $this->assertSame(Booking::STATUS_ACCEPTED, $toAccept->refresh()->status);
        $this->assertSame(Booking::STATUS_REJECTED, $toReject->refresh()->status);
        $this->assertSame(Booking::STATUS_COMPLETED, $toComplete->refresh()->status);
        $this->assertSame(Booking::STATUS_CANCELLED, $toCancel->refresh()->status);
        $this->assertSame('Cancelled by provider', collect($toCancel->history)->last()['note']);
    }

    public function test_steps_that_do_not_fit_the_current_status_are_refused(): void
    {
        $pending = Booking::factory()->for($this->service)->create();
        $cancelled = Booking::factory()->cancelled()->for($this->service)->create();

        $this->actingAs($this->provider);
        $this->patch(route('provider.bookings.update', $pending), ['status' => 'completed'])->assertSessionHasErrors('action');
        $this->patch(route('provider.bookings.update', $cancelled), ['status' => 'accepted'])->assertSessionHasErrors('action');
        $this->patch(route('provider.bookings.update', $pending), ['status' => 'pending'])->assertSessionHasErrors('status');

        $this->assertSame(Booking::STATUS_PENDING, $pending->refresh()->status);
        $this->assertSame(Booking::STATUS_CANCELLED, $cancelled->refresh()->status);
    }

    public function test_another_providers_booking_cannot_be_changed(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs($this->provider)
            ->patch(route('provider.bookings.update', $booking), ['status' => 'accepted'])
            ->assertNotFound();

        $this->assertSame(Booking::STATUS_PENDING, $booking->refresh()->status);
    }
}
