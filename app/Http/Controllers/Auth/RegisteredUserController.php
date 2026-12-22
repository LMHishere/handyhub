<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', [
            'selectedRole' => $request->query('role') === User::ROLE_PROVIDER ? User::ROLE_PROVIDER : User::ROLE_CUSTOMER,
        ]);
    }

    /**
     * Create a customer, or a provider who waits for admin approval, and log them in.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isProvider = $data['role'] === User::ROLE_PROVIDER;

        $user = User::create([
            'role' => $data['role'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'status' => User::STATUS_ACTIVE,
            ...($isProvider ? [
                'business_name' => trim($data['business_name']),
                'location' => isset($data['location']) ? trim($data['location']) : null,
                'approved' => false,
                'availability' => User::DEFAULT_AVAILABILITY,
                'gallery' => [],
            ] : []),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())->with('status', $isProvider
            ? 'Welcome to HandyHub! An admin will review your profile before it appears in search.'
            : 'Welcome to HandyHub!');
    }
}
