<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A Monday after the frozen "now".
     */
    private const MONDAY = '2027-01-04';

    private User $provider;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01 08:00:00');
        $this->provider = User::factory()->provider()->create();
        $this->service = Service::factory()->for($this->provider, 'provider')->create(['price' => 25, 'duration' => 60]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'service_id' => $this->service->id,
            'date' => self::MONDAY,
            'time' => '10:00',
            'phone' => '012 345 678',
            'location' => 'St 271, Toul Tum Pung',
            'notes' => 'Gate code 42',
        ], $overrides);
    }

    public function test_customer_can_request_a_booking(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)
            ->post(route('bookings.store'), $this->form())
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHas('status');

        $booking = Booking::sole();
        $this->assertTrue($booking->customer->is($customer));
        $this->assertTrue($booking->provider->is($this->provider));
        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertSame(self::MONDAY, $booking->date->toDateString());
        $this->assertSame('10:00', substr($booking->time, 0, 5));
        $this->assertSame('St 271, Toul Tum Pung', $booking->location);
        $this->assertSame('Gate code 42', $booking->notes);
        $this->assertNull($booking->lat);
        $this->assertSame(Booking::STATUS_PENDING, $booking->history[0]['status']);
    }

    public function test_price_comes_from_the_service_not_the_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->form(['price' => 1]));

        $this->assertSame('25.00', Booking::sole()->price);
    }

    public function test_pinned_location_is_saved_and_can_replace_the_address(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('bookings.store'), $this->form(['location' => '', 'lat' => '11.5564123', 'lng' => '104.9282']))
            ->assertSessionHasNoErrors();

        $booking = Booking::sole();
        $this->assertSame(Booking::PINNED_LOCATION_LABEL, $booking->location);
        $this->assertSame(11.556412, $booking->lat);
        $this->assertSame(104.9282, $booking->lng);
    }

    public function test_a_taken_time_is_refused(): void
    {
        Booking::factory()->for($this->service)->create(['date' => self::MONDAY, 'time' => '10:00']);

        $this->actingAs(User::factory()->create())
            ->from(route('providers.show', $this->provider))
            ->post(route('bookings.store'), $this->form())
            ->assertRedirect(route('providers.show', $this->provider))
            ->assertSessionHasErrors(['time' => 'Sorry, that time was just taken. Please pick another.']);

        $this->assertSame(1, Booking::count());
    }

    public function test_times_outside_working_hours_and_days_off_are_refused(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['time' => '20:00']))->assertSessionHasErrors('time');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['date' => '2027-01-03']))->assertSessionHasErrors('time');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['date' => '2026-12-28']))->assertSessionHasErrors('date');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['date' => '2027-06-01']))->assertSessionHasErrors('date');

        $this->assertSame(0, Booking::count());
    }

    public function test_hidden_services_and_providers_that_are_not_public_cannot_be_booked(): void
    {
        $customer = User::factory()->create();
        $inactive = Service::factory()->inactive()->for($this->provider, 'provider')->create();
        $unapproved = Service::factory()->for(User::factory()->unapproved(), 'provider')->create();

        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['service_id' => $inactive->id]))->assertSessionHasErrors('service_id');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['service_id' => $unapproved->id]))->assertSessionHasErrors('service_id');

        $this->assertSame(0, Booking::count());
    }

    public function test_phone_and_location_are_checked(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['phone' => '12345']))->assertSessionHasErrors('phone');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['phone' => 'call me 0123456']))->assertSessionHasErrors('phone');
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['location' => '']))
            ->assertSessionHasErrors(['location' => 'Please enter the location where the service is needed, or use your current location.']);
        $this->actingAs($customer)->post(route('bookings.store'), $this->form(['lat' => '200', 'lng' => '104.9']))->assertSessionHasErrors('lat');

        $this->assertSame(0, Booking::count());
    }

    public function test_only_customers_can_book(): void
    {
        $this->post(route('bookings.store'), $this->form())->assertRedirect(route('login'));
        $this->actingAs($this->provider)->post(route('bookings.store'), $this->form())->assertRedirect(route('provider.dashboard'));
        $this->actingAs(User::factory()->admin()->create())->post(route('bookings.store'), $this->form())->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, Booking::count());
    }

    public function test_slots_endpoint_lists_times_with_labels(): void
    {
        Booking::factory()->for($this->service)->create(['date' => self::MONDAY, 'time' => '09:00']);

        $this->getJson(route('providers.slots', [$this->provider, 'service' => $this->service->id, 'date' => self::MONDAY]))
            ->assertOk()
            ->assertJsonCount(8, 'slots')
            ->assertJsonPath('slots.0', ['time' => '09:00', 'available' => false, 'label' => '9:00 AM'])
            ->assertJsonPath('slots.4', ['time' => '13:00', 'available' => true, 'label' => '1:00 PM']);
    }

    public function test_slots_endpoint_refuses_other_providers_services_and_hidden_profiles(): void
    {
        $other = Service::factory()->create();
        $unapproved = User::factory()->unapproved()->create();

        $this->getJson(route('providers.slots', [$this->provider, 'service' => $other->id, 'date' => self::MONDAY]))->assertNotFound();
        $this->getJson(route('providers.slots', [$unapproved, 'service' => $this->service->id, 'date' => self::MONDAY]))->assertNotFound();
        $this->getJson(route('providers.slots', [$this->provider, 'date' => self::MONDAY]))->assertUnprocessable();
    }

    public function test_profile_shows_the_booking_form_for_each_kind_of_visitor(): void
    {
        $page = route('providers.show', $this->provider);

        $this->get($page)->assertSee('Log in to book')->assertSee('Select');
        $this->actingAs(User::factory()->create())->get($page)->assertSee('Request booking')->assertSee('Use my current location', false);
        $this->actingAs($this->provider)->get($page)->assertSee('Only customer accounts can make bookings.');
    }

    public function test_profile_that_is_not_public_explains_booking_is_closed(): void
    {
        $provider = User::factory()->unapproved()->create();
        Service::factory()->for($provider, 'provider')->create();

        $this->actingAs($provider)->get(route('providers.show', $provider))->assertSee('Booking opens once this profile is public.');
    }
}
