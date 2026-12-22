<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Overview: totals and the next three bookings.
     */
    public function __invoke(Request $request): View
    {
        $customer = $request->user();
        $completed = $customer->customerBookings()->where('status', Booking::STATUS_COMPLETED);

        return view('customer.overview', [
            'stats' => [
                'upcoming' => $customer->customerBookings()->holdingSlot()->count(),
                'completed' => (clone $completed)->count(),
                'spent' => (float) (clone $completed)->sum('price'),
                'toReview' => $customer->bookingsToReview()->count(),
            ],
            'upcoming' => $customer->customerBookings()
                ->holdingSlot()
                ->with(['service', 'provider', 'review'])
                ->orderBy('date')
                ->orderBy('time')
                ->limit(3)
                ->get(),
        ]);
    }
}
