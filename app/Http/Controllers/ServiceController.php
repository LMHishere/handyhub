<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    /**
     * @var list<string>
     */
    public const SORTS = ['rating', 'price-asc', 'price-desc', 'reviews', 'new'];

    /**
     * @var list<float>
     */
    public const MIN_RATINGS = [4.5, 4.0, 3.0];

    private const PER_PAGE = 12;

    /**
     * Search, filter and sort the services customers can book.
     */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $services = Service::bookable()
            ->withProviderRating()
            ->with(['provider', 'category'])
            ->when($filters['category'], fn (Builder $query, int $id) => $query->where('category_id', $id))
            ->when($filters['min'] !== null, fn (Builder $query) => $query->where('price', '>=', $filters['min']))
            ->when($filters['max'] !== null, fn (Builder $query) => $query->where('price', '<=', $filters['max']))
            ->when($filters['location'], fn (Builder $query, string $location) => $query
                ->whereHas('provider', fn (Builder $provider) => $provider->where('location', $location)))
            ->when($filters['rating'], fn (Builder $query, float $rating) => $query->whereProviderRatingAtLeast($rating))
            ->tap(fn (Builder $query) => $this->applyKeyword($query, $filters['q']))
            ->tap(fn (Builder $query) => $this->applySort($query, $filters['sort']))
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'filters' => $filters,
            'anyListed' => $services->total() > 0 || Service::bookable()->exists(),
            'categories' => Category::orderBy('id')->get(),
            'locations' => User::publicProviders()
                ->whereNotNull('location')
                ->where('location', '!=', '')
                ->distinct()
                ->orderBy('location')
                ->pluck('location')
                ->all(),
        ]);
    }

    /**
     * The search filters from the query string, with anything unexpected dropped.
     *
     * @return array{q: string, category: int|null, min: float|null, max: float|null, rating: float|null, location: string|null, sort: string}
     */
    private function filters(Request $request): array
    {
        $number = fn (string $key): ?float => is_numeric($request->query($key)) ? (float) $request->query($key) : null;
        $rating = $number('rating');

        return [
            'q' => trim((string) $request->query('q', '')),
            'category' => $request->integer('category') ?: null,
            'min' => $number('min'),
            'max' => $number('max'),
            'rating' => in_array($rating, self::MIN_RATINGS, true) ? $rating : null,
            'location' => $request->filled('location') ? (string) $request->query('location') : null,
            'sort' => in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'rating',
        ];
    }

    /**
     * Every word must appear in the service, its provider or its category.
     */
    private function applyKeyword(Builder $query, string $keyword): void
    {
        foreach (preg_split('/\s+/', $keyword, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.$word.'%';

            $query->where(fn (Builder $match) => $match
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('provider', fn (Builder $provider) => $provider
                    ->where('business_name', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('location', 'like', $like))
                ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', $like)));
        }
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'reviews' => $query->orderByDesc('provider_rating_count'),
            'new' => $query->orderByDesc('services.created_at'),
            default => $query->orderByDesc('provider_rating_avg')->orderByDesc('provider_rating_count'),
        };

        $query->orderByDesc('services.id');
    }
}
