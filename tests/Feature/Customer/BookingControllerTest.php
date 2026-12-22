<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_upcoming_is_the_default_list_soonest_first(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Later job']))->create(['date' => now()->addDays(5)->toDateString()]);
        Booking::factory()->accepted()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Sooner job']))->create(['date' => now()->addDay()->toDateString()]);
        Booking::factory()->completed()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Old job']))->create();
        Booking::factory()->for(Service::factory()->state(['title' => 'Someone else job']))->create();

        $this->actingAs($customer)
            ->get(route('customer.bookings.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sooner job', 'Later job'])
            ->assertDontSee('Old job')
            ->assertDontSee('Someone else job');
    }

    public function test_filters_show_completed_closed_and_all_bookings(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Pending job']))->create();
        Booking::factory()->completed()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Done job']))->create();
        Booking::factory()->rejected()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Rejected job']))->create();
        Booking::factory()->cancelled()->for($customer, 'customer')->for(Service::factory()->state(['title' => 'Cancelled job']))->create();

        $this->actingAs($customer);
        $this->get(route('customer.bookings.index', ['filter' => 'completed']))
            ->assertSee('Done job')->assertSee('★ Leave a review')->assertDontSee('Pending job')->assertDontSee('Rejected job');
        $this->get(route('customer.bookings.index', ['filter' => 'closed']))
            ->assertSee('Rejected job')->assertSee('Cancelled job')->assertDontSee('Done job');
        $this->get(route('customer.bookings.index', ['filter' => 'all']))
            ->assertSee('Pending job')->assertSee('Done job')->assertSee('Cancelled job');
        $this->get(route('customer.bookings.index', ['filter' => 'nonsense']))
            ->assertOk()->assertSee('Pending job')->assertDontSee('Done job');
    }

    public function test_long_lists_are_split_into_pages(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->count(11)->for($customer, 'customer')->create();

        $this->actingAs($customer)
            ->get(route('customer.bookings.index', ['filter' => 'all']))
            ->assertOk()
            ->assertSee('Page 1 of 2');
    }

    public function test_card_shows_provider_phone_once_accepted_and_map_link(): void
    {
        $customer = User::factory()->create();
        $provider = User::factory()->provider()->create(['phone' => '099 111 222']);
        $service = Service::factory()->for($provider, 'provider')->create();
        Booking::factory()->for($customer, 'customer')->for($service)->create();

        $this->actingAs($customer)->get(route('customer.bookings.index'))->assertDontSee('099 111 222');

        Booking::query()->update(['status' => Booking::STATUS_ACCEPTED, 'lat' => 11.5564, 'lng' => 104.9282]);

        $this->get(route('customer.bookings.index'))
            ->assertSee('099 111 222')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=11.556400%2C104.928200', false);
    }

    public function test_reviewed_booking_shows_the_rating_instead_of_the_button(): void
    {
        $customer = User::factory()->create();
        $booking = Booking::factory()->completed()->for($customer, 'customer')->create();
        Review::factory()->for($booking)->create(['rating' => 4]);

        $this->actingAs($customer)
            ->get(route('customer.bookings.index', ['filter' => 'completed']))
            ->assertSee('You rated')
            ->assertDontSee('★ Leave a review');
    }

    public function test_customer_can_cancel_a_pending_or_accepted_booking(): void
    {
        $customer = User::factory()->create();
        $pending = Booking::factory()->for($customer, 'customer')->create();
        $accepted = Booking::factory()->accepted()->for($customer, 'customer')->create();

        $this->actingAs($customer)->patch(route('customer.bookings.cancel', $pending))->assertSessionHas('status', 'Booking cancelled.');
        $this->actingAs($customer)->patch(route('customer.bookings.cancel', $accepted))->assertSessionHasNoErrors();

        $pending->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $pending->status);
        $lastChange = collect($pending->history)->last();
        $this->assertSame(Booking::STATUS_CANCELLED, $lastChange['status']);
        $this->assertSame('Cancelled by customer', $lastChange['note']);
        $this->assertSame(Booking::STATUS_CANCELLED, $accepted->refresh()->status);
    }

    public function test_finished_bookings_cannot_be_cancelled(): void
    {
        $customer = User::factory()->create();
        $completed = Booking::factory()->completed()->for($customer, 'customer')->create();

        $this->actingAs($customer)
            ->patch(route('customer.bookings.cancel', $completed))
            ->assertSessionHasErrors(['booking' => 'This booking can no longer be cancelled.']);

        $this->assertSame(Booking::STATUS_COMPLETED, $completed->refresh()->status);
    }

    public function test_another_customers_booking_cannot_be_cancelled(): void
    {
        $booking = Booking::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('customer.bookings.cancel', $booking))
            ->assertNotFound();

        $this->assertSame(Booking::STATUS_PENDING, $booking->refresh()->status);
    }

    public function test_only_customers_open_the_customer_pages(): void
    {
        $this->get(route('customer.bookings.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->provider()->create())
            ->get(route('customer.bookings.index'))
            ->assertRedirect(route('provider.dashboard'));
    }
}
