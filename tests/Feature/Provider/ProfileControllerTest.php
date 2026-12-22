<?php

namespace Tests\Feature\Provider;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->provider = User::factory()->provider()->create();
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

    public function test_provider_updates_business_details(): void
    {
        $this->actingAs($this->provider)
            ->put(route('provider.profile.update'), ['business_name' => 'Heng Repairs', 'location' => 'Toul Kork', 'bio' => 'Fast and tidy.'])
            ->assertSessionHas('status', 'Profile saved.');

        $this->provider->refresh();
        $this->assertSame('Heng Repairs', $this->provider->business_name);
        $this->assertSame('Toul Kork', $this->provider->location);
        $this->assertSame('Fast and tidy.', $this->provider->bio);
    }

    public function test_business_name_is_required(): void
    {
        $this->actingAs($this->provider)
            ->put(route('provider.profile.update'), ['business_name' => ''])
            ->assertSessionHasErrors(['business_name' => 'Business name is required.']);
    }

    public function test_avatar_upload_replaces_and_removes_the_file(): void
    {
        $this->actingAs($this->provider)->post(route('provider.profile.avatar.update'), ['avatar' => $this->photo()])->assertSessionHas('status', 'Photo updated.');
        $first = $this->provider->refresh()->avatar;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->provider)->post(route('provider.profile.avatar.update'), ['avatar' => $this->photo()]);
        $second = $this->provider->refresh()->avatar;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($this->provider)->delete(route('provider.profile.avatar.destroy'))->assertSessionHas('status', 'Photo removed.');
        $this->assertNull($this->provider->refresh()->avatar);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_non_images_are_refused(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.profile.avatar.update'), ['avatar' => UploadedFile::fake()->createWithContent('notes.txt', 'hello')])
            ->assertSessionHasErrors(['avatar' => 'Please choose a JPG, PNG, WebP or GIF image.']);

        $this->assertNull($this->provider->refresh()->avatar);
    }

    public function test_gallery_upload_adds_photos_and_remove_deletes_one(): void
    {
        $this->actingAs($this->provider)
            ->post(route('provider.gallery.store'), ['photos' => [$this->photo('a.png'), $this->photo('b.png')]])
            ->assertSessionHas('status', '2 photos added.');

        $gallery = $this->provider->refresh()->gallery;
        $this->assertCount(2, $gallery);

        $this->actingAs($this->provider)->delete(route('provider.gallery.destroy', 0))->assertSessionHas('status', 'Photo removed.');

        $this->assertSame([$gallery[1]], $this->provider->refresh()->gallery);
        Storage::disk('public')->assertMissing($gallery[0]);
        Storage::disk('public')->assertExists($gallery[1]);
        $this->actingAs($this->provider)->delete(route('provider.gallery.destroy', 5))->assertNotFound();
    }

    public function test_gallery_holds_at_most_twelve_photos(): void
    {
        $this->provider->update(['gallery' => array_map(fn (int $i): string => "gallery/{$i}.png", range(1, 11))]);

        $this->actingAs($this->provider)
            ->post(route('provider.gallery.store'), ['photos' => [$this->photo('a.png'), $this->photo('b.png')]])
            ->assertSessionHasErrors(['photos' => 'You can add 1 more photo (12 photos max).']);

        $this->provider->update(['gallery' => array_map(fn (int $i): string => "gallery/{$i}.png", range(1, 12))]);

        $this->actingAs($this->provider)
            ->post(route('provider.gallery.store'), ['photos' => [$this->photo()]])
            ->assertSessionHasErrors(['photos' => 'Gallery is full (12 photos max).']);

        $this->assertCount(12, $this->provider->refresh()->gallery);
    }

    public function test_profile_page_shows_the_gallery(): void
    {
        $this->provider->update(['gallery' => ['gallery/one.png'], 'business_name' => 'Heng Repairs']);

        $this->actingAs($this->provider)
            ->get(route('provider.profile.edit'))
            ->assertOk()
            ->assertSee('Heng Repairs')
            ->assertSee('storage/gallery/one.png');
    }
}
