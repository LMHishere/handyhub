<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;

class ServiceController extends Controller
{
    /**
     * Show or hide any provider's service on the public site.
     */
    public function toggle(Service $service): RedirectResponse
    {
        $service->update(['active' => ! $service->active]);

        return back()->with('status', $service->active ? 'Service is visible to customers.' : 'Service hidden from customers.');
    }

    /**
     * Delete any service. Its bookings keep their record and show "Removed service".
     */
    public function destroy(Service $service): RedirectResponse
    {
        $service->deleteImageFile();
        $service->delete();

        return back()->with('status', 'Service deleted.');
    }
}
