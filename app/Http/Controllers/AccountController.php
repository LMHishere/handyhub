<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the Account page forms. Shared by every role; each dashboard shows its own Account page.
 */
class AccountController extends Controller
{
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('status', 'Profile saved.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->string('password')->toString()]);
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }
}
