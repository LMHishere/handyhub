<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_shows_totals_and_the_next_bookings(): void
    {
        $customer = User::factory()->create(['name' => 'Hekki Sok']);
        $service = Service::factory()->create(['title' => 'Deep clean', 'price' => 30]);
        Booking::factory()->for($customer, 'customer')->for($service)->create(['date' => now()->addDays(2)->toDateString()]);
        Booking::factory()->accepted()->for($customer, 'customer')->for($service)->create();
        Booking::factory()->completed()->for($customer, 'customer')->for($service)->create(['price' => 30]);
        $reviewed = Booking::factory()->completed()->for($customer, 'customer')->for($service)->create(['price' => 19.5]);
        Review::factory()->for($reviewed)->create();
        Booking::factory()->cancelled()->for($customer, 'customer')->create();
        Booking::factory()->completed()->create(['price' => 999]);

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Hello, Hekki')
            ->assertSeeInOrder(['Upcoming', '2', 'Completed', '2', 'Total spent', '$49.50', 'To review', '1'])
            ->assertSee('Deep clean')
            ->assertSee('Cancel booking');
    }

    public function test_overview_with_no_bookings_suggests_finding_a_service(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Nothing booked yet.');
    }

    public function test_sidebar_counts_bookings_waiting_for_a_review(): void
    {
        $customer = User::factory()->create();
        Booking::factory()->completed()->count(2)->for($customer, 'customer')->create();

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertSee('<span class="count" title="Completed bookings to review">2</span>', false);
    }
}
