<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_shows_totals_requests_and_checklist(): void
    {
        $provider = User::factory()->provider()->create(['name' => 'Dara Heng', 'bio' => 'Ten years of plumbing.']);
        $service = Service::factory()->for($provider, 'provider')->create();
        $customer = User::factory()->create(['name' => 'Sal Customer']);
        Booking::factory()->for($service)->for($customer, 'customer')->create();
        Booking::factory()->accepted()->for($service)->create();
        Booking::factory()->completed()->for($service)->create(['price' => 40]);
        $reviewed = Booking::factory()->completed()->for($service)->create(['price' => 20]);
        Review::factory()->for($reviewed)->create(['rating' => 4]);
        Review::factory()->hidden()->for(Booking::factory()->completed()->for($service)->state(['price' => 0]))->create(['rating' => 1]);

        $this->actingAs($provider)
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Welcome, Dara')
            ->assertSeeInOrder(['New requests', '1', 'Upcoming', '1', 'Earnings', '$60', 'Rating', '4.0 ★', '1 review'])
            ->assertSee('Sal Customer')
            ->assertSee('Accept')
            ->assertSee('<span class="muted">Write a description</span>', false)
            ->assertSee('Upload a logo or photo</a>', false)
            ->assertDontSee('Awaiting approval.');
    }

    public function test_unapproved_provider_sees_the_approval_notice(): void
    {
        $this->actingAs(User::factory()->unapproved()->create())
            ->get(route('provider.dashboard'))
            ->assertOk()
            ->assertSee('Awaiting approval.');
    }

    public function test_only_providers_open_the_provider_pages(): void
    {
        $this->get(route('provider.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('provider.services.index'))->assertRedirect(route('customer.dashboard'));
    }

    public function test_every_section_opens(): void
    {
        $this->actingAs(User::factory()->provider()->create());

        foreach (['provider.bookings.index', 'provider.services.index', 'provider.services.create', 'provider.profile.edit',
            'provider.availability.edit', 'provider.reviews.index', 'provider.account'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
