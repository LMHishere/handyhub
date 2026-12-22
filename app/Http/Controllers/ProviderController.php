<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProviderController extends Controller
{
    /**
     * A provider's public profile. Unapproved or suspended providers can only be previewed by themselves or an admin.
     */
    public function show(Request $request, User $provider): View
    {
        $viewer = $request->user();
        $canPreview = $viewer !== null && ($viewer->is($provider) || $viewer->isAdmin());

        abort_unless($provider->isProvider() && ($provider->isPublicProvider() || $canPreview), 404);

        $visibleReviews = fn (Builder $reviews) => $reviews->visible();
        $provider->loadAvg(['receivedReviews as rating_avg' => $visibleReviews], 'rating')
            ->loadCount([
                'receivedReviews as rating_count' => $visibleReviews,
                'providerBookings as completed_jobs_count' => fn (Builder $bookings) => $bookings->where('status', Booking::STATUS_COMPLETED),
            ]);

        $services = $provider->services()
            ->unless($canPreview, fn (Builder $query) => $query->active())
            ->withRating()
            ->with('category')
            ->orderBy('id')
            ->get();

        $reviews = $provider->receivedReviews()
            ->visible()
            ->with(['customer', 'service'])
            ->latest()
            ->get();

        return view('providers.show', [
            'provider' => $provider,
            'services' => $services,
            'reviews' => $reviews,
            'ratingDistribution' => collect([5, 4, 3, 2, 1])
                ->mapWithKeys(fn (int $stars) => [$stars => $reviews->where('rating', $stars)->count()]),
            'categories' => $services->pluck('category')->filter()->unique('id')->values(),
            'isOwner' => $viewer?->is($provider) ?? false,
            'selectedServiceId' => $request->integer('service') ?: null,
            'bookableServices' => $services->where('active', true)->values(),
        ]);
    }

    /**
     * Times the provider offers for a service on a date, for the booking form.
     */
    public function slots(Request $request, User $provider): JsonResponse
    {
        abort_unless($provider->isPublicProvider(), 404);

        $validated = $request->validate([
            'service' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $service = $provider->services()->active()->findOrFail($validated['service']);

        $slots = collect($provider->slotsFor($validated['date'], $service->duration))
            ->map(fn (array $slot): array => [
                ...$slot,
                'label' => Carbon::createFromFormat('H:i', $slot['time'])->format('g:i A'),
            ]);

        return response()->json(['slots' => $slots]);
    }
}
