<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_providers_include_only_approved_active_providers(): void
    {
        $visible = User::factory()->provider()->create();
        User::factory()->unapproved()->create();
        User::factory()->provider()->suspended()->create();
        User::factory()->create();
        User::factory()->admin()->create();

        $this->assertEquals([$visible->id], User::publicProviders()->pluck('id')->all());
    }

    public function test_is_public_provider_rejects_unapproved_suspended_and_non_providers(): void
    {
        $this->assertTrue(User::factory()->provider()->make()->isPublicProvider());
        $this->assertFalse(User::factory()->unapproved()->make()->isPublicProvider());
        $this->assertFalse(User::factory()->provider()->suspended()->make()->isPublicProvider());
        $this->assertFalse(User::factory()->make()->isPublicProvider());
    }

    public function test_awaiting_approval_lists_undecided_active_providers_only(): void
    {
        $waiting = User::factory()->unapproved()->create();
        User::factory()->provider()->create();
        User::factory()->declined()->create();
        User::factory()->unapproved()->suspended()->create();
        User::factory()->create();

        $this->assertEquals([$waiting->id], User::awaitingApproval()->pluck('id')->all());
    }

    public function test_availability_is_stored_and_read_back_as_an_array(): void
    {
        $provider = User::factory()->provider()->create();

        $this->assertSame(User::DEFAULT_AVAILABILITY, $provider->fresh()->availability);
    }

    public function test_password_is_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->assertNotSame('secret123', $user->getAttributes()['password']);
        $this->assertTrue(password_verify('secret123', $user->password));
    }

    public function test_provider_and_customer_booking_relations_point_at_the_right_users(): void
    {
        $booking = Booking::factory()->create();

        $this->assertTrue($booking->provider->providerBookings->contains($booking));
        $this->assertTrue($booking->customer->customerBookings->contains($booking));
        $this->assertTrue($booking->provider->services->contains($booking->service));
    }

    public function test_deleting_a_provider_deletes_their_services_and_bookings(): void
    {
        $booking = Booking::factory()->create();
        $service = $booking->service;

        $booking->provider->delete();

        $this->assertModelMissing($service);
        $this->assertModelMissing($booking);
    }

    public function test_deleting_a_customer_deletes_their_bookings_but_keeps_the_service(): void
    {
        $booking = Booking::factory()->create();

        $booking->customer->delete();

        $this->assertModelMissing($booking);
        $this->assertModelExists(Service::find($booking->service_id));
    }
}
