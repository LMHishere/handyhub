<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\ServiceRequest;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        return view('provider.services.index', [
            'services' => $request->user()->services()->with('category')->withCount('bookings')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('provider.services.form', ['service' => null, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $request->user()->services()->create([
            ...$this->attributes($request),
            'image' => $request->file('image')?->store('services', 'public'),
        ]);

        return redirect()->route('provider.services.index')->with('status', 'Service added.');
    }

    public function edit(Request $request, Service $service): View
    {
        $this->ensureOwn($request, $service);

        return view('provider.services.form', ['service' => $service, 'categories' => Category::query()->orderBy('name')->get()]);
    }

    /**
     * Save changes. A new image replaces the old file; "Remove image" deletes it.
     */
    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $this->ensureOwn($request, $service);

        $attributes = $this->attributes($request);

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            $service->deleteImageFile();
            $attributes['image'] = $request->file('image')?->store('services', 'public');
        }

        $service->update($attributes);

        return redirect()->route('provider.services.index')->with('status', 'Service updated.');
    }

    /**
     * Show or hide the service on the public site.
     */
    public function toggle(Request $request, Service $service): RedirectResponse
    {
        $this->ensureOwn($request, $service);

        $service->update(['active' => ! $service->active]);

        return back()->with('status', $service->active ? 'Service is visible to customers.' : 'Service hidden from customers.');
    }

    /**
     * Delete a service with no open bookings. Past bookings keep their price and show "Service removed".
     */
    public function destroy(Request $request, Service $service): RedirectResponse
    {
        $this->ensureOwn($request, $service);

        $open = $service->bookings()->holdingSlot()->count();

        if ($open > 0) {
            return back()->withErrors([
                'action' => "This service has {$open} open ".str('booking')->plural($open).'. Hide it instead, or finish those bookings first.',
            ]);
        }

        $service->deleteImageFile();
        $service->delete();

        return back()->with('status', 'Service deleted.');
    }

    /**
     * @return array{title: string, category_id: int, price: float, duration: int, active: bool, description: ?string}
     */
    private function attributes(ServiceRequest $request): array
    {
        return [
            'title' => $request->string('title')->toString(),
            'category_id' => $request->integer('category_id'),
            'price' => round($request->float('price'), 2),
            'duration' => $request->integer('duration'),
            'active' => $request->boolean('active'),
            'description' => $request->input('description'),
        ];
    }

    /**
     * Another provider's service is treated as missing.
     */
    private function ensureOwn(Request $request, Service $service): void
    {
        abort_unless($service->provider_id === $request->user()->id, 404);
    }
}
