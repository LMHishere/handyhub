<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_list_searches_people_services_and_booking_numbers(): void
    {
        $mine = Booking::factory()
            ->for(User::factory()->state(['name' => 'Sal Customer']), 'customer')
            ->for(Service::factory()->state(['title' => 'Fix tap']))
            ->create();
        Booking::factory()->for(Service::factory()->state(['title' => 'Paint wall']))->create();

        $this->actingAs($this->admin);
        $this->get(route('admin.bookings.index'))->assertSee('Fix tap')->assertSee('Paint wall');
        $this->get(route('admin.bookings.index', ['q' => 'sal']))->assertSee('Fix tap')->assertDontSee('Paint wall');
        $this->get(route('admin.bookings.index', ['q' => $mine->reference]))->assertSee('Fix tap')->assertDontSee('Paint wall');
        $this->get(route('admin.bookings.index', ['status' => 'completed']))->assertSee('No bookings match.');
    }

    public function test_admin_can_set_any_status_and_it_is_recorded(): void
    {
        $booking = Booking::factory()->cancelled()->create();

        $this->actingAs($this->admin)
            ->patch(route('admin.bookings.status', $booking), ['status' => 'accepted'])
            ->assertSessionHas('status', 'Booking status changed to accepted.');

        $booking->refresh();
        $this->assertSame(Booking::STATUS_ACCEPTED, $booking->status);
        $this->assertSame('Changed by admin', collect($booking->history)->last()['note']);

        $this->actingAs($this->admin)->patch(route('admin.bookings.status', $booking), ['status' => 'lost'])->assertSessionHasErrors('status');
    }

    public function test_details_page_shows_history_and_location(): void
    {
        $booking = Booking::factory()->accepted()->withExactLocation()->create(['location' => 'Near the market', 'notes' => 'Blue gate']);

        $this->actingAs($this->admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Near the market')
            ->assertSee('Exact location')
            ->assertSee('Blue gate')
            ->assertSeeInOrder(['History', 'pending', 'accepted']);
    }

    public function test_deleting_a_booking_removes_its_review(): void
    {
        $booking = Booking::factory()->completed()->create();
        $review = Review::factory()->for($booking)->create();

        $this->actingAs($this->admin)
            ->delete(route('admin.bookings.destroy', $booking))
            ->assertRedirect(route('admin.bookings.index'))
            ->assertSessionHas('status', 'Booking deleted.');

        $this->assertModelMissing($booking);
        $this->assertModelMissing($review);
    }
}
