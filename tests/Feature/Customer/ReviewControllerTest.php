<?php

namespace Tests\Feature\Customer;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        $this->booking = Booking::factory()->completed()->for($this->customer, 'customer')->create();
    }

    public function test_customer_can_review_a_completed_booking(): void
    {
        $this->actingAs($this->customer)->get(route('customer.reviews.create', $this->booking))->assertOk()->assertSee('Submit review');

        $this->actingAs($this->customer)
            ->post(route('customer.reviews.store', $this->booking), ['rating' => 5, 'comment' => 'Fast and tidy work.'])
            ->assertRedirect(route('customer.reviews.index'))
            ->assertSessionHas('status', 'Thanks for your review!');

        $review = Review::sole();
        $this->assertSame(5, $review->rating);
        $this->assertSame('Fast and tidy work.', $review->comment);
        $this->assertSame($this->booking->provider_id, $review->provider_id);
        $this->assertSame($this->booking->service_id, $review->service_id);
        $this->assertTrue($review->customer->is($this->customer));
        $this->assertFalse($review->hidden);
    }

    public function test_rating_and_comment_are_required(): void
    {
        $this->actingAs($this->customer)
            ->post(route('customer.reviews.store', $this->booking), ['rating' => 6, 'comment' => 'ok'])
            ->assertSessionHasErrors([
                'rating' => 'Please choose a star rating.',
                'comment' => 'Please write a few words about your experience.',
            ]);

        $this->assertSame(0, Review::count());
    }

    public function test_bookings_that_are_not_completed_or_already_reviewed_cannot_be_reviewed(): void
    {
        $pending = Booking::factory()->for($this->customer, 'customer')->create();
        Review::factory()->for($this->booking)->create();

        $this->actingAs($this->customer)
            ->post(route('customer.reviews.store', $pending), ['rating' => 5, 'comment' => 'Great job!'])
            ->assertSessionHasErrors(['booking' => 'You can review a booking once it is completed.']);
        $this->actingAs($this->customer)
            ->post(route('customer.reviews.store', $this->booking), ['rating' => 5, 'comment' => 'Great job!'])
            ->assertSessionHasErrors(['booking' => 'You have already reviewed this booking.']);

        $this->assertSame(1, Review::count());
    }

    public function test_another_customers_booking_cannot_be_reviewed(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('customer.reviews.store', $this->booking), ['rating' => 1, 'comment' => 'Never used them'])
            ->assertNotFound();

        $this->assertSame(0, Review::count());
    }

    public function test_my_reviews_lists_own_reviews_with_replies_and_hidden_badge(): void
    {
        Review::factory()->hidden()->for($this->booking)->create(['comment' => 'Came late but good.', 'reply' => 'Sorry about the traffic!']);
        Review::factory()->create(['comment' => 'Not mine']);

        $this->actingAs($this->customer)
            ->get(route('customer.reviews.index'))
            ->assertOk()
            ->assertSee('Came late but good.')
            ->assertSee('Sorry about the traffic!')
            ->assertSee('hidden by admin')
            ->assertDontSee('Not mine');
    }

    public function test_customer_can_edit_a_review_and_the_reply_stays(): void
    {
        $review = Review::factory()->for($this->booking)->create(['rating' => 2, 'reply' => 'We will do better.']);

        $this->actingAs($this->customer)->get(route('customer.reviews.edit', $review))->assertOk()->assertSee('Edit your review');
        $this->actingAs($this->customer)
            ->put(route('customer.reviews.update', $review), ['rating' => 4, 'comment' => 'Better on the second visit.'])
            ->assertSessionHas('status', 'Review updated.');

        $review->refresh();
        $this->assertSame(4, $review->rating);
        $this->assertSame('Better on the second visit.', $review->comment);
        $this->assertSame('We will do better.', $review->reply);
        $this->assertNotNull($review->edited_at);
    }

    public function test_customer_can_delete_a_review_and_review_again(): void
    {
        $review = Review::factory()->for($this->booking)->create();

        $this->actingAs($this->customer)->delete(route('customer.reviews.destroy', $review))->assertSessionHas('status', 'Review deleted.');

        $this->assertModelMissing($review);
        $this->actingAs($this->customer)->get(route('customer.reviews.create', $this->booking))->assertOk();
    }

    public function test_another_customers_review_cannot_be_changed(): void
    {
        $review = Review::factory()->for($this->booking)->create(['comment' => 'Original words']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('customer.reviews.edit', $review))->assertNotFound();
        $this->actingAs($stranger)->put(route('customer.reviews.update', $review), ['rating' => 1, 'comment' => 'Changed words'])->assertNotFound();
        $this->actingAs($stranger)->delete(route('customer.reviews.destroy', $review))->assertNotFound();

        $this->assertSame('Original words', $review->refresh()->comment);
    }
}
