<?php

namespace Tests\Feature\Models;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_holding_slot_includes_pending_and_accepted_only(): void
    {
        $pending = Booking::factory()->create();
        $accepted = Booking::factory()->accepted()->create();
        Booking::factory()->completed()->create();
        Booking::factory()->rejected()->create();
        Booking::factory()->cancelled()->create();

        $this->assertEqualsCanonicalizing(
            [$pending->id, $accepted->id],
            Booking::holdingSlot()->pluck('id')->all(),
        );
    }

    public function test_exact_location_is_read_back_as_numbers(): void
    {
        $booking = Booking::factory()->withExactLocation()->create()->fresh();

        $this->assertTrue($booking->hasExactLocation());
        $this->assertSame(11.5564, $booking->lat);
        $this->assertSame(104.9282, $booking->lng);
    }

    public function test_booking_without_shared_location_has_no_exact_location(): void
    {
        $booking = Booking::factory()->create()->fresh();

        $this->assertFalse($booking->hasExactLocation());
        $this->assertNull($booking->lat);
    }

    public function test_booking_copies_the_provider_and_price_of_its_service(): void
    {
        $booking = Booking::factory()->create();

        $this->assertSame($booking->service->provider_id, $booking->provider_id);
        $this->assertSame($booking->service->price, $booking->fresh()->price);
    }

    public function test_history_is_stored_and_read_back_as_a_list(): void
    {
        $booking = Booking::factory()->accepted()->create()->fresh();

        $this->assertSame(
            [Booking::STATUS_PENDING, Booking::STATUS_ACCEPTED],
            array_column($booking->history, 'status'),
        );
        $this->assertTrue($booking->date->isFuture());
    }
}
