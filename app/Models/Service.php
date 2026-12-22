<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Something a provider offers, with its price and length in minutes.
 */
#[Fillable(['provider_id', 'category_id', 'title', 'description', 'price', 'duration', 'active', 'image'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    /**
     * Lengths a provider can choose for a service, in minutes.
     *
     * @var list<int>
     */
    public const DURATIONS = [30, 60, 90, 120, 180, 240, 300, 480];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration' => 'integer',
            'active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * e.g. "45 min", "1 hr", "1 hr 30 min".
     */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::describeDuration((int) $this->duration));
    }

    /**
     * Delete the uploaded image file, if there is one. The column is left for the caller to change.
     */
    public function deleteImageFile(): void
    {
        if ($this->image) {
            Storage::disk('public')->delete($this->image);
        }
    }

    /**
     * e.g. 90 → "1 hr 30 min".
     */
    public static function describeDuration(int $minutes): string
    {
        if ($minutes < 60) {
            return $minutes.' min';
        }

        $rest = $minutes % 60;

        return intdiv($minutes, 60).' hr'.($rest ? ' '.$rest.' min' : '');
    }

    /**
     * Adds rating_avg and rating_count for this service, from reviews customers can see.
     */
    #[Scope]
    protected function withRating(Builder $query): Builder
    {
        return $query
            ->withAvg(['reviews as rating_avg' => fn (Builder $reviews) => $reviews->visible()], 'rating')
            ->withCount(['reviews as rating_count' => fn (Builder $reviews) => $reviews->visible()]);
    }

    /**
     * Adds provider_rating_avg and provider_rating_count: the rating of the provider behind each service.
     */
    #[Scope]
    protected function withProviderRating(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('services.*');
        }

        return $query->addSelect([
            'provider_rating_avg' => self::providerReviews()->selectRaw('avg(rating)'),
            'provider_rating_count' => self::providerReviews()->selectRaw('count(*)'),
        ]);
    }

    /**
     * Only services whose provider's visible rating is at least $minimum.
     *
     * The number is written into the SQL rather than bound: SQLite would compare the average
     * with a bound value as text and never match. $minimum is a float, so this is safe.
     */
    #[Scope]
    protected function whereProviderRatingAtLeast(Builder $query, float $minimum): Builder
    {
        return $query->where(
            self::providerReviews()->selectRaw('avg(rating)')->toBase(),
            '>=',
            DB::raw(number_format($minimum, 2, '.', '')),
        );
    }

    /**
     * Visible reviews of the provider of the service in the outer query.
     *
     * @return Builder<Review>
     */
    private static function providerReviews(): Builder
    {
        return Review::query()
            ->whereColumn('reviews.provider_id', 'services.provider_id')
            ->where('hidden', false);
    }

    /**
     * Services the provider has switched on.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Services customers can book: switched on, from a provider who is approved and not suspended.
     */
    #[Scope]
    protected function bookable(Builder $query): Builder
    {
        return $query->where('active', true)
            ->whereHas('provider', fn (Builder $provider) => $provider->publicProviders());
    }
}
