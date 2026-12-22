<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookable_includes_only_active_services_of_public_providers(): void
    {
        $bookable = Service::factory()->create();
        Service::factory()->inactive()->create();
        Service::factory()->for(User::factory()->unapproved(), 'provider')->create();
        Service::factory()->for(User::factory()->provider()->suspended(), 'provider')->create();

        $this->assertEquals([$bookable->id], Service::bookable()->pluck('id')->all());
    }

    public function test_active_excludes_switched_off_services(): void
    {
        $active = Service::factory()->create();
        Service::factory()->inactive()->create();

        $this->assertEquals([$active->id], Service::active()->pluck('id')->all());
    }

    public function test_price_is_read_with_two_decimals(): void
    {
        $service = Service::factory()->create(['price' => 20]);

        $this->assertSame('20.00', $service->fresh()->price);
    }

    public function test_deleting_a_service_keeps_its_bookings_without_a_service(): void
    {
        $booking = Booking::factory()->create();

        $booking->service->delete();

        $this->assertNull($booking->fresh()->service_id);
        $this->assertNull($booking->fresh()->service);
    }
}
