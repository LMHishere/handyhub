<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProviderController extends Controller
{
    /**
     * Filters for the providers table, with their labels.
     *
     * @var array<string, string>
     */
    public const FILTERS = [
        '' => 'All providers',
        'pending' => 'Awaiting approval',
        'declined' => 'Declined',
        'approved' => 'Approved',
        'suspended' => 'Suspended',
    ];

    public const SERVICES_PER_PAGE = 20;

    /**
     * Providers (not-yet-approved ones first) and, below them, every service on the site.
     */
    public function index(Request $request): View
    {
        $filter = array_key_exists((string) $request->query('filter'), self::FILTERS) ? (string) $request->query('filter') : '';
        $search = trim((string) $request->query('q'));
        $categoryId = $request->integer('category') ?: null;

        $providers = User::query()
            ->where('role', User::ROLE_PROVIDER)
            ->when($filter === 'pending', fn (Builder $query) => $query->where('approved', false)->where('declined', false))
            ->when($filter === 'declined', fn (Builder $query) => $query->where('approved', false)->where('declined', true))
            ->when($filter === 'approved', fn (Builder $query) => $query->where('approved', true)->where('status', User::STATUS_ACTIVE))
            ->when($filter === 'suspended', fn (Builder $query) => $query->where('status', User::STATUS_SUSPENDED))
            ->withCount('services')
            ->withRating()
            ->orderBy('approved')
            ->latest()
            ->latest('id')
            ->get();

        $services = Service::query()
            ->with(['provider', 'category'])
            ->when($categoryId, fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('provider', fn (Builder $provider) => $provider
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%"))))
            ->orderBy('id')
            ->paginate(self::SERVICES_PER_PAGE, pageName: 'services_page')
            ->withQueryString();

        return view('admin.providers', [
            'providers' => $providers,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'services' => $services,
            'search' => $search,
            'categoryId' => $categoryId,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    /**
     * Approve, decline or revoke a provider. Declined providers can still be approved later.
     */
    public function updateApproval(Request $request, User $provider): RedirectResponse
    {
        abort_unless($provider->isProvider(), 404);

        $action = $request->validate(['action' => ['required', Rule::in(['approve', 'decline', 'revoke'])]])['action'];

        [$attributes, $message] = match ($action) {
            'approve' => [['approved' => true, 'declined' => false], 'Provider approved and now visible in search.'],
            'decline' => [['approved' => false, 'declined' => true], 'Provider request declined.'],
            'revoke' => [['approved' => false], 'Approval revoked. The provider is hidden from customers.'],
        };

        $provider->update($attributes);

        return back()->with('status', $message);
    }
}
