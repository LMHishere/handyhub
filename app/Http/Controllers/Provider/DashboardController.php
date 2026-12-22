<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Overview: totals, the next four requests to answer, and the setup checklist.
     */
    public function __invoke(Request $request): View
    {
        $provider = $request->user();
        $bookings = fn (): Builder => $provider->providerBookings()->getQuery();
        $visibleReviews = $provider->receivedReviews()->visible();

        return view('provider.overview', [
            'stats' => [
                'pending' => $bookings()->where('status', Booking::STATUS_PENDING)->count(),
                'accepted' => $bookings()->where('status', Booking::STATUS_ACCEPTED)->count(),
                'earnings' => (float) $bookings()->where('status', Booking::STATUS_COMPLETED)->sum('price'),
                'ratingAvg' => (clone $visibleReviews)->avg('rating'),
                'ratingCount' => (clone $visibleReviews)->count(),
            ],
            'requests' => $bookings()
                ->where('status', Booking::STATUS_PENDING)
                ->with(['customer', 'service'])
                ->orderBy('date')
                ->orderBy('time')
                ->limit(4)
                ->get(),
            'checklist' => [
                ['done' => filled($provider->bio), 'label' => 'Write a description', 'url' => route('provider.profile.edit')],
                ['done' => filled($provider->avatar), 'label' => 'Upload a logo or photo', 'url' => route('provider.profile.edit')],
                ['done' => ! empty($provider->gallery), 'label' => 'Add work photos to your gallery', 'url' => route('provider.profile.edit')],
                ['done' => $provider->services()->exists(), 'label' => 'Add at least one service with a price', 'url' => route('provider.services.create')],
                ['done' => ! empty($provider->availability['days'] ?? []), 'label' => 'Set your working hours', 'url' => route('provider.availability.edit')],
                ['done' => $provider->approved, 'label' => 'Get approved by an admin', 'url' => null],
            ],
        ]);
    }
}
