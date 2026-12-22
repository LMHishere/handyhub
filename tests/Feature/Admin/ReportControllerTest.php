<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-03-15 10:00:00');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_reports_show_totals_charts_and_top_providers(): void
    {
        $cleaning = Category::factory()->create(['name' => 'Home Cleaning', 'icon' => '🧹']);
        $provider = User::factory()->provider()->create(['business_name' => 'Sparkle Co']);
        $service = Service::factory()->for($provider, 'provider')->for($cleaning)->create();
        Booking::factory()->completed()->for($service)->create(['price' => 40, 'date' => '2027-03-01']);
        $reviewed = Booking::factory()->completed()->for($service)->create(['price' => 20, 'date' => '2027-02-10']);
        Review::factory()->for($reviewed)->create(['rating' => 4]);
        Booking::factory()->rejected()->for($service)->create(['date' => '2027-03-02']);
        Booking::factory()->for($service)->create(['date' => '2027-03-20']);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Bookings', '4', '2 completed'])
            ->assertSeeInOrder(['Completed revenue', '$60', 'avg', '$30'])
            ->assertSeeInOrder(['Avg. rating', '4.00 ★', '1 review', '67% accept rate'])
            ->assertSeeInOrder(['🧹 Home Cleaning', '$60'])
            ->assertSeeInOrder(['Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'])
            ->assertSeeInOrder(['Top providers', 'Sparkle Co', '4', '2', '$60']);
    }

    public function test_range_limits_bookings_to_recent_dates(): void
    {
        $service = Service::factory()->create();
        Booking::factory()->completed()->for($service)->create(['price' => 40, 'date' => '2027-03-01']);
        Booking::factory()->completed()->for($service)->create(['price' => 15, 'date' => '2026-06-01']);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', ['range' => 30]))
            ->assertOk()
            ->assertSeeInOrder(['Completed revenue', '$40'])
            ->assertSeeInOrder(['Bookings', '1', '1 completed']);
    }

    public function test_csv_export_lists_bookings_in_range(): void
    {
        $customer = User::factory()->create(['name' => 'Sal "The Boss" Customer']);
        $service = Service::factory()->for(User::factory()->provider()->state(['business_name' => 'Heng Repairs']), 'provider')->create(['title' => 'Fix tap']);
        $booking = Booking::factory()->for($customer, 'customer')->for($service)->create(['date' => '2027-03-01', 'time' => '09:00', 'price' => 25]);
        Booking::factory()->create(['date' => '2026-01-01']);

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export', ['range' => 30]));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $lines = array_values(array_filter(explode("\n", $response->streamedContent())));
        $this->assertCount(2, $lines);
        $this->assertSame('"Booking ID",Date,Time,Customer,Provider,Service,Price,Status,Created', $lines[0]);
        $this->assertStringStartsWith($booking->reference.',2027-03-01,09:00,"Sal ""The Boss"" Customer","Heng Repairs","Fix tap",25.00,pending,', $lines[1]);
    }

    public function test_only_admins_see_reports(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertRedirect(route('customer.dashboard'));
        $this->actingAs(User::factory()->provider()->create())->get(route('admin.reports.export'))->assertRedirect(route('provider.dashboard'));
    }

    public function test_every_admin_section_opens(): void
    {
        Booking::factory()->create();
        Review::factory()->create();
        $this->actingAs($this->admin);

        foreach (['admin.users.index', 'admin.users.create', 'admin.categories.index', 'admin.categories.create', 'admin.providers.index',
            'admin.bookings.index', 'admin.reviews.index', 'admin.account'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('admin.bookings.show', Booking::first()))->assertOk()->assertSee('History');
    }
}
