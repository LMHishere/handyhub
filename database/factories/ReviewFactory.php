<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * Define the model's default state: a visible review of a completed booking.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->completed(),
            'customer_id' => fn (array $attributes) => Booking::find($attributes['booking_id'])->customer_id,
            'provider_id' => fn (array $attributes) => Booking::find($attributes['booking_id'])->provider_id,
            'service_id' => fn (array $attributes) => Booking::find($attributes['booking_id'])->service_id,
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
            'reply' => '',
            'hidden' => false,
            'flagged' => false,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (array $attributes) => [
            'hidden' => true,
        ]);
    }

    public function flagged(): static
    {
        return $this->state(fn (array $attributes) => [
            'flagged' => true,
        ]);
    }
}
