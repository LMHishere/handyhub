<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Work photos on the public profile, stored as a list of file paths on the user.
 */
class GalleryController extends Controller
{
    public const MAX_PHOTOS = 12;

    public function store(Request $request): RedirectResponse
    {
        $room = self::MAX_PHOTOS - count($request->user()->gallery ?? []);

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.max(0, $room)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ], [
            'photos.required' => 'Please choose at least one photo.',
            'photos.max' => $room > 0
                ? "You can add {$room} more ".str('photo')->plural($room).' (12 photos max).'
                : 'Gallery is full (12 photos max).',
            'photos.*.max' => 'Each photo must be under 4 MB.',
            'photos.*' => 'Please choose JPG, PNG, WebP or GIF images.',
        ]);

        $paths = collect($request->file('photos'))->map(fn ($photo): string => $photo->store('gallery', 'public'))->all();

        DB::transaction(function () use ($request, $paths): void {
            $provider = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $provider->update(['gallery' => [...($provider->gallery ?? []), ...$paths]]);
        });

        $added = count($paths);

        return back()->with('status', $added.' '.str('photo')->plural($added).' added.');
    }

    /**
     * Remove the photo at a position in the gallery and delete its file.
     */
    public function destroy(Request $request, int $index): RedirectResponse
    {
        $removed = DB::transaction(function () use ($request, $index): ?string {
            $provider = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $gallery = $provider->gallery ?? [];

            if (! array_key_exists($index, $gallery)) {
                return null;
            }

            $path = $gallery[$index];
            unset($gallery[$index]);
            $provider->update(['gallery' => array_values($gallery)]);

            return $path;
        });

        abort_if($removed === null, 404);

        Storage::disk('public')->delete($removed);

        return back()->with('status', 'Photo removed.');
    }
}
