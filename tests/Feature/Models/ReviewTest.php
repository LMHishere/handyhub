<?php

namespace Tests\Feature\Models;

use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_visible_excludes_reviews_hidden_by_an_admin(): void
    {
        $shown = Review::factory()->create();
        $flagged = Review::factory()->flagged()->create();
        Review::factory()->hidden()->create();

        $this->assertEqualsCanonicalizing([$shown->id, $flagged->id], Review::visible()->pluck('id')->all());
    }

    public function test_a_booking_can_have_only_one_review(): void
    {
        $review = Review::factory()->create();

        $this->expectException(QueryException::class);

        Review::factory()->create(['booking_id' => $review->booking_id]);
    }

    public function test_review_belongs_to_the_people_and_service_of_its_booking(): void
    {
        $review = Review::factory()->create();

        $this->assertTrue($review->booking->review->is($review));
        $this->assertTrue($review->provider->is($review->booking->provider));
        $this->assertTrue($review->customer->is($review->booking->customer));
        $this->assertTrue($review->service->is($review->booking->service));
    }

    public function test_deleting_a_booking_deletes_its_review(): void
    {
        $review = Review::factory()->create();

        $review->booking->delete();

        $this->assertModelMissing($review);
    }
}
