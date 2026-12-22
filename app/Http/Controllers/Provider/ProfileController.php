<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\BusinessProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Profile & photos page: business details, logo and the work gallery.
     */
    public function edit(): View
    {
        return view('provider.profile');
    }

    public function update(BusinessProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profile saved.');
    }

    /**
     * Replace the logo or photo shown beside the business name.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate(
            ['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096']],
            ['avatar.max' => 'The photo is too large. Please choose one under 4 MB.', 'avatar.*' => 'Please choose a JPG, PNG, WebP or GIF image.'],
        );

        $provider = $request->user();
        $old = $provider->avatar;
        $provider->update(['avatar' => $request->file('avatar')->store('avatars', 'public')]);

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('status', 'Photo updated.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $provider = $request->user();

        if ($provider->avatar) {
            Storage::disk('public')->delete($provider->avatar);
            $provider->update(['avatar' => null]);
        }

        return back()->with('status', 'Photo removed.');
    }
}
