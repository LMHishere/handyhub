<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_for_an_empty_site(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Find and book trusted local pros in minutes.')
            ->assertSee('No providers yet.');
    }

    public function test_stats_count_only_public_providers_bookable_services_and_completed_jobs(): void
    {
        $service = Service::factory()->create();
        Service::factory()->inactive()->for($service->provider, 'provider')->create();
        User::factory()->unapproved()->create();
        Booking::factory()->completed()->for($service)->create(['provider_id' => $service->provider_id]);
        Booking::factory()->for($service)->create(['provider_id' => $service->provider_id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('stats', ['providers' => 1, 'services' => 1, 'completed' => 1]);
    }

    public function test_category_cards_count_bookable_services_only(): void
    {
        $category = Category::factory()->create(['name' => 'Plumbing']);
        Service::factory()->count(2)->for($category)->create();
        Service::factory()->inactive()->for($category)->create();

        $response = $this->get(route('home'))->assertOk();

        $this->assertSame(2, $response->viewData('categories')->firstWhere('name', 'Plumbing')->bookable_services_count);
        $response->assertSee('2 services');
    }

    public function test_top_providers_are_ordered_by_visible_rating_and_hide_non_public_ones(): void
    {
        $great = Review::factory()->create(['rating' => 5])->provider;
        $good = Review::factory()->create(['rating' => 3])->provider;
        Review::factory()->hidden()->create(['rating' => 1, 'provider_id' => $great->id]);
        $suspended = User::factory()->provider()->suspended()->create();

        $top = $this->get(route('home'))->assertOk()->viewData('topProviders');

        $this->assertEquals([$great->id, $good->id], $top->take(2)->pluck('id')->all());
        $this->assertLessThanOrEqual(4, $top->count());
        $this->assertEquals(5.0, (float) $top->first()->rating_avg);
        $this->assertFalse($top->contains($suspended));
    }
}
