<?php

namespace Tests\Feature\Provider;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->provider = User::factory()->provider()->create();
        $this->category = Category::factory()->create();
    }

    /**
     * A real 1×1 PNG, so the image rule passes without the GD extension.
     */
    private function photo(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Fix a leaking tap',
            'category_id' => $this->category->id,
            'price' => '$1,250.5',
            'duration' => 90,
            'active' => '1',
            'description' => 'Parts not included.',
        ], $overrides);
    }

    public function test_provider_adds_a_service_with_an_image(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.services.store'), $this->form(['image' => $this->photo()]))
            ->assertRedirect(route('provider.services.index'))
            ->assertSessionHas('status', 'Service added.');

        $service = Service::sole();
        $this->assertTrue($service->provider->is($this->provider));
        $this->assertSame('Fix a leaking tap', $service->title);
        $this->assertSame('1250.50', $service->price);
        $this->assertSame(90, $service->duration);
        $this->assertTrue($service->active);
        Storage::disk('public')->assertExists($service->image);
    }

    public function test_title_price_and_duration_are_checked(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.services.store'), $this->form(['title' => 'ab', 'price' => 'free', 'duration' => 45, 'category_id' => 999]))
            ->assertSessionHasErrors([
                'title' => 'Please enter a title (at least 3 characters).',
                'price' => 'Please enter a price greater than 0 (numbers only, e.g. 50).',
                'duration', 'category_id',
            ]);

        $this->assertSame(0, Service::count());
    }

    public function test_list_shows_services_with_booking_counts(): void
    {
        $service = Service::factory()->for($this->provider, 'provider')->create(['title' => 'Deep clean']);
        Booking::factory()->count(3)->for($service)->create();
        Service::factory()->create(['title' => 'Not mine']);

        $this->actingAs($this->provider)
            ->get(route('provider.services.index'))
            ->assertSee('Deep clean')
            ->assertSeeInOrder(['Deep clean', '3', 'active'])
            ->assertDontSee('Not mine');
    }

    public function test_provider_edits_a_service_and_replaces_its_image(): void
    {
        Storage::disk('public')->put('services/old.png', 'x');
        $service = Service::factory()->for($this->provider, 'provider')->create(['image' => 'services/old.png']);

        $this->actingAs($this->provider)->get(route('provider.services.edit', $service))->assertOk()->assertSee('Save changes');
        $this->actingAs($this->provider)
            ->put(route('provider.services.update', $service), $this->form(['title' => 'New title', 'active' => '0', 'image' => $this->photo()]))
            ->assertSessionHas('status', 'Service updated.');

        $service->refresh();
        $this->assertSame('New title', $service->title);
        $this->assertFalse($service->active);
        Storage::disk('public')->assertMissing('services/old.png');
        Storage::disk('public')->assertExists($service->image);
    }

    public function test_remove_image_deletes_the_file(): void
    {
        Storage::disk('public')->put('services/old.png', 'x');
        $service = Service::factory()->for($this->provider, 'provider')->create(['image' => 'services/old.png']);

        $this->actingAs($this->provider)->put(route('provider.services.update', $service), $this->form(['remove_image' => '1']));

        $this->assertNull($service->refresh()->image);
        Storage::disk('public')->assertMissing('services/old.png');
    }

    public function test_hide_and_show_toggle(): void
    {
        $service = Service::factory()->for($this->provider, 'provider')->create();

        $this->actingAs($this->provider)->patch(route('provider.services.toggle', $service))->assertSessionHas('status', 'Service hidden from customers.');
        $this->assertFalse($service->refresh()->active);
        $this->actingAs($this->provider)->patch(route('provider.services.toggle', $service))->assertSessionHas('status', 'Service is visible to customers.');
        $this->assertTrue($service->refresh()->active);
    }

    public function test_service_with_open_bookings_cannot_be_deleted(): void
    {
        $service = Service::factory()->for($this->provider, 'provider')->create();
        Booking::factory()->count(2)->for($service)->create();

        $this->actingAs($this->provider)
            ->delete(route('provider.services.destroy', $service))
            ->assertSessionHasErrors(['action' => 'This service has 2 open bookings. Hide it instead, or finish those bookings first.']);

        $this->assertModelExists($service);
    }

    public function test_deleting_keeps_past_bookings(): void
    {
        $service = Service::factory()->for($this->provider, 'provider')->create();
        $past = Booking::factory()->completed()->for($service)->create();

        $this->actingAs($this->provider)->delete(route('provider.services.destroy', $service))->assertSessionHas('status', 'Service deleted.');

        $this->assertModelMissing($service);
        $this->assertNull($past->refresh()->service_id);
    }

    public function test_another_providers_service_cannot_be_touched(): void
    {
        $service = Service::factory()->create(['title' => 'Theirs']);

        $this->actingAs($this->provider);
        $this->get(route('provider.services.edit', $service))->assertNotFound();
        $this->put(route('provider.services.update', $service), $this->form())->assertNotFound();
        $this->patch(route('provider.services.toggle', $service))->assertNotFound();
        $this->delete(route('provider.services.destroy', $service))->assertNotFound();

        $this->assertSame('Theirs', $service->refresh()->title);
    }
}
