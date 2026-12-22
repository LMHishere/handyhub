<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_shows_business_services_and_working_hours(): void
    {
        $provider = User::factory()->provider()->create(['business_name' => 'Heng Repairs', 'location' => 'Toul Tum Pung']);
        Service::factory()->for($provider, 'provider')->create(['title' => 'Fix a leak', 'price' => 20, 'duration' => 90]);

        $this->get(route('providers.show', $provider))
            ->assertOk()
            ->assertSee('Heng Repairs')
            ->assertSee('Toul Tum Pung')
            ->assertSee('Fix a leak')
            ->assertSee('1 hr 30 min')
            ->assertSee('Mon, Tue, Wed, Thu, Fri · 9:00 AM – 5:00 PM');
    }

    public function test_inactive_services_are_hidden_from_customers(): void
    {
        $provider = User::factory()->provider()->create();
        Service::factory()->inactive()->for($provider, 'provider')->create(['title' => 'Old offer']);

        $this->get(route('providers.show', $provider))->assertDontSee('Old offer');
    }

    public function test_owner_sees_inactive_services_marked(): void
    {
        $provider = User::factory()->provider()->create();
        Service::factory()->inactive()->for($provider, 'provider')->create(['title' => 'Old offer']);

        $this->actingAs($provider)
            ->get(route('providers.show', $provider))
            ->assertSee('Old offer')
            ->assertSee('inactive');
    }

    public function test_unapproved_provider_is_hidden_from_the_public(): void
    {
        $provider = User::factory()->unapproved()->create();

        $this->get(route('providers.show', $provider))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('providers.show', $provider))->assertNotFound();
    }

    public function test_owner_and_admin_can_preview_a_profile_that_is_not_public(): void
    {
        $provider = User::factory()->unapproved()->create();

        $this->actingAs($provider)->get(route('providers.show', $provider))
            ->assertOk()->assertSee('awaiting admin approval');
        $this->actingAs(User::factory()->admin()->create())->get(route('providers.show', $provider))
            ->assertOk();
    }

    public function test_suspended_provider_preview_says_suspended(): void
    {
        $provider = User::factory()->provider()->suspended()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('providers.show', $provider))
            ->assertSee('account suspended');
    }

    public function test_customer_and_admin_accounts_have_no_profile(): void
    {
        $this->get(route('providers.show', User::factory()->create()))->assertNotFound();
        $this->get(route('providers.show', User::factory()->admin()->create()))->assertNotFound();
    }

    public function test_reviews_show_rating_summary_and_replies_but_not_hidden_ones(): void
    {
        $shown = Review::factory()->create(['rating' => 4, 'comment' => 'Quick and tidy', 'reply' => 'Thank you!']);
        $provider = $shown->provider;
        Review::factory()->create(['rating' => 2, 'provider_id' => $provider->id]);
        Review::factory()->hidden()->create(['rating' => 1, 'comment' => 'Rude words', 'provider_id' => $provider->id]);

        $this->get(route('providers.show', $provider))
            ->assertOk()
            ->assertSee('Quick and tidy')
            ->assertSee('Thank you!')
            ->assertDontSee('Rude words')
            ->assertSee('3.0')
            ->assertSee('2 reviews');
    }

    public function test_counts_completed_jobs(): void
    {
        $service = Service::factory()->create();
        Booking::factory()->count(2)->completed()->for($service)->create(['provider_id' => $service->provider_id]);
        Booking::factory()->for($service)->create(['provider_id' => $service->provider_id]);

        $this->get(route('providers.show', $service->provider_id))->assertSee('2 jobs done');
    }

    public function test_review_text_is_escaped(): void
    {
        $review = Review::factory()->create(['comment' => '<script>alert(1)</script>']);

        $this->get(route('providers.show', $review->provider))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
