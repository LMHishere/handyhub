<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $query
     * @return list<int>
     */
    private function resultIds(array $query = []): array
    {
        return $this->get(route('services.index', $query))
            ->assertOk()
            ->viewData('services')
            ->pluck('id')
            ->all();
    }

    public function test_lists_only_bookable_services(): void
    {
        $shown = Service::factory()->create();
        Service::factory()->inactive()->create();
        Service::factory()->for(User::factory()->unapproved(), 'provider')->create();
        Service::factory()->for(User::factory()->provider()->suspended(), 'provider')->create();

        $this->assertEquals([$shown->id], $this->resultIds());
    }

    public function test_more_than_one_page_of_results_shows_next_and_previous_links(): void
    {
        $provider = User::factory()->provider()->create();
        Service::factory()->count(13)->for($provider, 'provider')->create();

        $this->get(route('services.index', ['sort' => 'new']))
            ->assertOk()
            ->assertSee('Page 1 of 2')
            ->assertSee('Next →');
        $this->get(route('services.index', ['sort' => 'new', 'page' => 2]))
            ->assertOk()
            ->assertSee('Page 2 of 2')
            ->assertSee('sort=new', false);
    }

    public function test_empty_site_invites_providers(): void
    {
        $this->get(route('services.index'))
            ->assertOk()
            ->assertSee('No services have been listed yet.');
    }

    public function test_no_matches_suggests_widening_the_search(): void
    {
        Service::factory()->create(['title' => 'Deep clean']);

        $this->get(route('services.index', ['q' => 'piano']))
            ->assertOk()
            ->assertSee('No services match your filters.');
    }

    public function test_filters_by_category(): void
    {
        $plumbing = Category::factory()->create();
        $leak = Service::factory()->for($plumbing)->create();
        Service::factory()->create();

        $this->assertEquals([$leak->id], $this->resultIds(['category' => $plumbing->id]));
    }

    public function test_filters_by_price_range_inclusive(): void
    {
        $cheap = Service::factory()->create(['price' => 20]);
        $mid = Service::factory()->create(['price' => 50]);
        Service::factory()->create(['price' => 120]);

        $this->assertEqualsCanonicalizing([$cheap->id, $mid->id], $this->resultIds(['max' => 50]));
        $this->assertEquals([$mid->id], $this->resultIds(['min' => 21, 'max' => 50]));
    }

    public function test_filters_by_provider_location(): void
    {
        $near = Service::factory()->for(User::factory()->provider()->state(['location' => 'Toul Tum Pung']), 'provider')->create();
        Service::factory()->for(User::factory()->provider()->state(['location' => 'Daun Penh']), 'provider')->create();

        $this->assertEquals([$near->id], $this->resultIds(['location' => 'Toul Tum Pung']));
    }

    public function test_keyword_must_match_every_word_across_service_provider_and_category(): void
    {
        $category = Category::factory()->create(['name' => 'Plumbing']);
        $match = Service::factory()->for($category)
            ->for(User::factory()->provider()->state(['business_name' => 'Heng Repairs']), 'provider')
            ->create(['title' => 'Fix a leak']);
        Service::factory()->for($category)->create(['title' => 'Install a sink']);

        $this->assertEquals([$match->id], $this->resultIds(['q' => 'heng plumbing']));
        $this->assertEquals([$match->id], $this->resultIds(['q' => 'LEAK']));
    }

    public function test_filters_by_minimum_provider_rating_ignoring_hidden_reviews(): void
    {
        $great = Review::factory()->create(['rating' => 5])->service;
        $poor = Review::factory()->create(['rating' => 2])->service;
        Review::factory()->hidden()->create(['rating' => 1, 'provider_id' => $great->provider_id]);

        $this->assertEquals([$great->id], $this->resultIds(['rating' => 4]));
        $this->assertNotContains($poor->id, $this->resultIds(['rating' => 4]));
    }

    public function test_sorts_by_price_and_by_rating(): void
    {
        $low = Review::factory()->create(['rating' => 2])->service;
        $low->update(['price' => 10]);
        $high = Review::factory()->create(['rating' => 5])->service;
        $high->update(['price' => 90]);
        $unrated = Service::factory()->create(['price' => 50]);

        $this->assertEquals([$low->id, $unrated->id, $high->id], $this->resultIds(['sort' => 'price-asc']));
        $this->assertEquals([$high->id, $unrated->id, $low->id], $this->resultIds(['sort' => 'price-desc']));
        $this->assertEquals([$high->id, $low->id, $unrated->id], $this->resultIds());
    }

    public function test_unknown_sort_and_bad_numbers_fall_back_safely(): void
    {
        Service::factory()->create();

        $this->get(route('services.index', ['sort' => 'drop table', 'min' => 'abc', 'rating' => '9']))
            ->assertOk();
    }

    public function test_location_options_come_from_public_providers_only(): void
    {
        Service::factory()->for(User::factory()->provider()->state(['location' => 'Toul Tum Pung']), 'provider')->create();
        User::factory()->unapproved()->create(['location' => 'Secret Place']);

        $this->get(route('services.index'))
            ->assertViewHas('locations', ['Toul Tum Pung']);
    }

    public function test_service_cards_link_to_the_provider_profile_with_the_service_selected(): void
    {
        $service = Service::factory()->create(['title' => 'Fix a leak', 'price' => 20]);

        $this->get(route('services.index'))
            ->assertSee('Fix a leak')
            ->assertSee('$20')
            ->assertSee(route('providers.show', ['provider' => $service->provider_id, 'service' => $service->id]), false);
    }
}
