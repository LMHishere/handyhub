<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    /**
     * Save a customer's booking request as pending.
     *
     * The provider row is locked while the slot is re-checked, so two customers cannot take the same time.
     * The price is copied from the service, never taken from the form.
     */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $service = Service::query()->bookable()->find($request->integer('service_id'));

        if ($service === null) {
            return back()->withInput()->withErrors(['service_id' => 'This service can no longer be booked.']);
        }

        $hasPin = $request->filled('lat') && $request->filled('lng');

        $booking = DB::transaction(function () use ($request, $service, $hasPin): ?Booking {
            $provider = User::query()->lockForUpdate()->findOrFail($service->provider_id);

            $slot = collect($provider->slotsFor($request->string('date')->toString(), $service->duration))
                ->firstWhere('time', $request->string('time')->toString());

            if ($slot === null || ! $slot['available']) {
                return null;
            }

            return Booking::create([
                'customer_id' => $request->user()->id,
                'provider_id' => $provider->id,
                'service_id' => $service->id,
                'price' => $service->price,
                'date' => $request->string('date')->toString(),
                'time' => $request->string('time')->toString(),
                'phone' => $request->string('phone')->toString(),
                'location' => $request->filled('location') ? $request->string('location')->toString() : Booking::PINNED_LOCATION_LABEL,
                'lat' => $hasPin ? round($request->float('lat'), 6) : null,
                'lng' => $hasPin ? round($request->float('lng'), 6) : null,
                'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
                'status' => Booking::STATUS_PENDING,
                'history' => [['status' => Booking::STATUS_PENDING, 'at' => now()->toIso8601String(), 'note' => '']],
            ]);
        });

        if ($booking === null) {
            return back()->withInput()->withErrors(['time' => 'Sorry, that time was just taken. Please pick another.']);
        }

        return redirect()->route('customer.dashboard')
            ->with('status', 'Booking requested! You will see it update here once the provider responds.');
    }
}
