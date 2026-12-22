<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state: a pending booking of a service, made by a customer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'provider_id' => fn (array $attributes) => Service::find($attributes['service_id'])->provider_id,
            'price' => fn (array $attributes) => Service::find($attributes['service_id'])->price,
            'customer_id' => User::factory(),
            'date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'time' => fake()->randomElement(['09:00', '10:00', '11:00', '14:00', '15:00']),
            'phone' => fake()->numerify('012 ### ###'),
            'location' => fake()->streetAddress(),
            'notes' => null,
            'status' => Booking::STATUS_PENDING,
            'history' => [['status' => Booking::STATUS_PENDING, 'at' => now()->toIso8601String(), 'note' => '']],
        ];
    }

    public function accepted(): static
    {
        return $this->withStatus(Booking::STATUS_ACCEPTED);
    }

    public function completed(): static
    {
        return $this->withStatus(Booking::STATUS_COMPLETED);
    }

    public function rejected(): static
    {
        return $this->withStatus(Booking::STATUS_REJECTED);
    }

    public function cancelled(): static
    {
        return $this->withStatus(Booking::STATUS_CANCELLED);
    }

    /**
     * The customer shared their current location (Phnom Penh).
     */
    public function withExactLocation(): static
    {
        return $this->state(fn (array $attributes) => [
            'lat' => 11.5564,
            'lng' => 104.9282,
        ]);
    }

    private function withStatus(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'history' => [
                ['status' => Booking::STATUS_PENDING, 'at' => now()->subDay()->toIso8601String(), 'note' => ''],
                ['status' => $status, 'at' => now()->toIso8601String(), 'note' => ''],
            ],
        ]);
    }
}
