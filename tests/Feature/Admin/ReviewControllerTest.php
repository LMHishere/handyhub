<?php

namespace Tests\Feature\Admin;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_reported_reviews_come_first_with_the_reason_and_filters_work(): void
    {
        Review::factory()->create(['comment' => 'Lovely job', 'rating' => 5]);
        Review::factory()->flagged()->create(['comment' => 'Fake review', 'rating' => 1, 'flag_reason' => 'Never met them']);
        Review::factory()->hidden()->create(['comment' => 'Rude words', 'rating' => 2]);

        $this->actingAs($this->admin);
        $this->get(route('admin.reviews.index'))
            ->assertSeeInOrder(['Fake review', 'Reported by provider: “Never met them”'])
            ->assertSeeInOrder(['Fake review', 'Lovely job']);
        $this->get(route('admin.reviews.index', ['filter' => 'flagged']))->assertSee('Fake review')->assertDontSee('Lovely job');
        $this->get(route('admin.reviews.index', ['filter' => 'hidden']))->assertSee('Rude words')->assertDontSee('Fake review');
        $this->get(route('admin.reviews.index', ['filter' => 'low']))->assertSee('Fake review')->assertSee('Rude words')->assertDontSee('Lovely job');
    }

    public function test_sidebar_counts_reported_reviews(): void
    {
        Review::factory()->flagged()->count(2)->create();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('<span class="count">2</span>', false);
    }

    public function test_hiding_settles_the_report_and_hides_from_ratings(): void
    {
        $review = Review::factory()->flagged()->create(['flag_reason' => 'Spam']);

        $this->actingAs($this->admin)->patch(route('admin.reviews.visibility', $review))->assertSessionHas('status', 'Review hidden from public.');

        $review->refresh();
        $this->assertTrue($review->hidden);
        $this->assertFalse($review->flagged);
        $this->assertNull($review->flag_reason);
        $this->assertSame(0, Review::query()->visible()->count());

        $this->actingAs($this->admin)->patch(route('admin.reviews.visibility', $review))->assertSessionHas('status', 'Review visible again.');
        $this->assertFalse($review->refresh()->hidden);
    }

    public function test_dismissing_keeps_the_review_and_delete_removes_it(): void
    {
        $review = Review::factory()->flagged()->create();

        $this->actingAs($this->admin)->patch(route('admin.reviews.dismiss', $review))->assertSessionHas('status', 'Report dismissed.');
        $review->refresh();
        $this->assertFalse($review->flagged);
        $this->assertFalse($review->hidden);

        $this->actingAs($this->admin)->delete(route('admin.reviews.destroy', $review))->assertSessionHas('status', 'Review deleted.');
        $this->assertModelMissing($review);
    }
}
