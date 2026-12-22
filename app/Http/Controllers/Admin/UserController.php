<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserController extends Controller
{
    public const PER_PAGE = 20;

    /**
     * Everyone, newest first, filtered by search text, role and status.
     */
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'role' => in_array($request->query('role'), [User::ROLE_CUSTOMER, User::ROLE_PROVIDER, User::ROLE_ADMIN], true) ? $request->query('role') : '',
            'status' => in_array($request->query('status'), [User::STATUS_ACTIVE, User::STATUS_SUSPENDED], true) ? $request->query('status') : '',
        ];

        $users = User::query()
            ->when($filters['q'] !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('name', 'like', '%'.$filters['q'].'%')
                ->orWhere('email', 'like', '%'.$filters['q'].'%')
                ->orWhere('business_name', 'like', '%'.$filters['q'].'%')))
            ->when($filters['role'], fn (Builder $query) => $query->where('role', $filters['role']))
            ->when($filters['status'], fn (Builder $query) => $query->where('status', $filters['status']))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => null]);
    }

    /**
     * Providers added by an admin start approved, with the default working hours.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $role = $request->string('role')->toString();
        $attributes = [
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->input('phone'),
            'password' => $request->string('password')->toString(),
            'role' => $role,
            'status' => User::STATUS_ACTIVE,
        ];

        if ($role === User::ROLE_PROVIDER) {
            $attributes += [
                'business_name' => $request->input('business_name') ?: $attributes['name'],
                'approved' => true,
                'availability' => User::DEFAULT_AVAILABILITY,
                'gallery' => [],
            ];
        }

        User::create($attributes);

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    /**
     * Name, email, phone, a provider's business name, and optionally a new password. The role stays.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->fill([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'phone' => $request->input('phone'),
        ]);

        if ($user->isProvider()) {
            $user->business_name = $request->input('business_name') ?: $user->name;
        }

        if ($request->filled('password')) {
            $user->password = $request->string('password')->toString();
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    /**
     * Suspend or reactivate. A suspended user is logged out on their next click and can't sign in.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['action' => "You can't suspend your own account."]);
        }

        $user->update(['status' => $user->isSuspended() ? User::STATUS_ACTIVE : User::STATUS_SUSPENDED]);

        return back()->with('status', "{$user->display_name} is now {$user->status}.");
    }

    /**
     * Delete the user with their services, bookings and reviews (the database cascades), and their uploaded photos.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['action' => "You can't delete your own account."]);
        }

        $files = collect([$user->avatar, ...($user->gallery ?? []), ...$user->services()->pluck('image')])->filter()->values()->all();

        $user->delete();
        Storage::disk('public')->delete($files);

        return redirect()->route('admin.users.index')->with('status', 'User deleted.');
    }
}
