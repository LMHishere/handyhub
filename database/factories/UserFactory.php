<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state: an active customer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => User::ROLE_CUSTOMER,
            'phone' => fake()->numerify('012 ### ###'),
            'status' => User::STATUS_ACTIVE,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * A customer (the default role, named for readability).
     */
    public function customer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
        ]);
    }

    /**
     * An approved provider with default working hours.
     */
    public function provider(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_PROVIDER,
            'business_name' => fake()->company(),
            'location' => fake()->city(),
            'bio' => fake()->sentence(),
            'approved' => true,
            'availability' => User::DEFAULT_AVAILABILITY,
            'gallery' => [],
        ]);
    }

    /**
     * A provider an admin has not approved yet.
     */
    public function unapproved(): static
    {
        return $this->provider()->state(fn (array $attributes) => [
            'approved' => false,
        ]);
    }

    /**
     * A provider whose request an admin declined.
     */
    public function declined(): static
    {
        return $this->unapproved()->state(fn (array $attributes) => [
            'declined' => true,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => User::STATUS_SUSPENDED,
        ]);
    }
}
