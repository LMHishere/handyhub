<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = User::factory()->provider()->create();
        $booking = Booking::factory()->completed()->for(Service::factory()->for($this->provider, 'provider'))->create();
        $this->review = Review::factory()->for($booking)->create(['comment' => 'Arrived on time.', 'rating' => 5]);
    }

    public function test_list_shows_own_reviews_including_hidden_ones(): void
    {
        Review::factory()->hidden()->for(Booking::factory()->completed()->for(Service::factory()->for($this->provider, 'provider')))->create(['comment' => 'Rude words']);
        Review::factory()->create(['comment' => 'Someone else']);

        $this->actingAs($this->provider)
            ->get(route('provider.reviews.index'))
            ->assertOk()
            ->assertSee('Arrived on time.')
            ->assertSee('Rude words')
            ->assertSee('hidden')
            ->assertDontSee('Someone else');
    }

    public function test_provider_replies_edits_and_deletes_the_reply(): void
    {
        $this->actingAs($this->provider)
            ->put(route('provider.reviews.reply', $this->review), ['reply' => 'Thank you!'])
            ->assertSessionHas('status', 'Reply posted.');
        $this->assertSame('Thank you!', $this->review->refresh()->reply);

        $this->actingAs($this->provider)
            ->put(route('provider.reviews.reply', $this->review), ['reply' => ''])
            ->assertSessionHasErrors(['reply' => 'Reply cannot be empty.']);
        $this->assertSame('Thank you!', $this->review->refresh()->reply);

        $this->actingAs($this->provider)->delete(route('provider.reviews.reply.destroy', $this->review))->assertSessionHas('status', 'Reply deleted.');
        $this->assertNull($this->review->refresh()->reply);
    }

    public function test_provider_reports_a_review_with_a_reason(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.reviews.flag', $this->review), ['reason' => 'Never worked for this person'])
            ->assertSessionHas('status', 'Review reported to admin.');

        $this->review->refresh();
        $this->assertTrue($this->review->flagged);
        $this->assertSame('Never worked for this person', $this->review->flag_reason);
        $this->assertFalse($this->review->hidden);

        $this->actingAs($this->provider)
            ->get(route('provider.reviews.index'))
            ->assertSee('Reported to admin: “Never worked for this person”');
    }

    public function test_another_providers_review_cannot_be_touched(): void
    {
        $stranger = User::factory()->provider()->create();

        $this->actingAs($stranger);
        $this->put(route('provider.reviews.reply', $this->review), ['reply' => 'Hi'])->assertNotFound();
        $this->delete(route('provider.reviews.reply.destroy', $this->review))->assertNotFound();
        $this->post(route('provider.reviews.flag', $this->review))->assertNotFound();

        $this->review->refresh();
        $this->assertFalse($this->review->flagged);
        $this->assertSame('', (string) $this->review->reply);
    }
}
