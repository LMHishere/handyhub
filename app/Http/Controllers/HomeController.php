<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Number of providers in "Top-rated providers".
     */
    private const TOP_PROVIDERS = 4;

    public function __invoke(): View
    {
        $activeServices = fn (Builder $services) => $services->active();

        return view('home', [
            'stats' => [
                'providers' => User::publicProviders()->count(),
                'services' => Service::bookable()->count(),
                'completed' => Booking::where('status', Booking::STATUS_COMPLETED)->count(),
            ],
            'categories' => Category::query()
                ->withCount(['services as bookable_services_count' => fn (Builder $services) => $services->bookable()])
                ->orderBy('id')
                ->get(),
            'topProviders' => User::publicProviders()
                ->withRating()
                ->withCount(['services as active_services_count' => $activeServices])
                ->withMin(['services as min_price' => $activeServices], 'price')
                ->with(['services' => fn ($services) => $services->active()->with('category')->orderBy('id')])
                ->orderByDesc('rating_avg')
                ->orderByDesc('rating_count')
                ->orderBy('id')
                ->limit(self::TOP_PROVIDERS)
                ->get(),
        ]);
    }
}
