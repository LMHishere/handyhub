<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An account: an admin, a service provider or a customer.
 *
 * @property array{days: list<int>, start: string, end: string, slotMinutes: int, blockedDates: list<string>}|null $availability
 * @property list<string>|null $gallery
 */
#[Fillable([
    'name', 'email', 'password', 'role', 'phone', 'status',
    'business_name', 'location', 'bio', 'avatar', 'approved', 'declined', 'availability', 'gallery',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PROVIDER = 'provider';

    public const ROLE_CUSTOMER = 'customer';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /**
     * Working hours a new provider starts with: Monday to Friday, 9 AM to 5 PM, one-hour slots.
     *
     * @var array{days: list<int>, start: string, end: string, slotMinutes: int, blockedDates: list<string>}
     */
    public const DEFAULT_AVAILABILITY = [
        'days' => [1, 2, 3, 4, 5],
        'start' => '09:00',
        'end' => '17:00',
        'slotMinutes' => 60,
        'blockedDates' => [],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'approved' => 'boolean',
            'declined' => 'boolean',
            'availability' => 'array',
            'gallery' => 'array',
        ];
    }

    /**
     * Services this provider offers.
     *
     * @return HasMany<Service, $this>
     */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class, 'provider_id');
    }

    /**
     * Bookings this customer made.
     *
     * @return HasMany<Booking, $this>
     */
    public function customerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    /**
     * Bookings customers made with this provider.
     *
     * @return HasMany<Booking, $this>
     */
    public function providerBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'provider_id');
    }

    /**
     * Reviews this customer wrote.
     *
     * @return HasMany<Review, $this>
     */
    public function writtenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    /**
     * Reviews customers left for this provider.
     *
     * @return HasMany<Review, $this>
     */
    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'provider_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isProvider(): bool
    {
        return $this->role === self::ROLE_PROVIDER;
    }

    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    /**
     * Name of the route for this user's own dashboard.
     */
    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_PROVIDER => 'provider.dashboard',
            default => 'customer.dashboard',
        };
    }

    /**
     * Whether customers can see and book this provider: approved by an admin and not suspended.
     */
    public function isPublicProvider(): bool
    {
        return $this->isProvider() && $this->approved && ! $this->isSuspended();
    }

    /**
     * Providers customers can see and book.
     */
    #[Scope]
    protected function publicProviders(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_PROVIDER)
            ->where('approved', true)
            ->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Adds rating_avg and rating_count from the reviews customers can see.
     */
    #[Scope]
    protected function withRating(Builder $query): Builder
    {
        return $query
            ->withAvg(['receivedReviews as rating_avg' => fn (Builder $reviews) => $reviews->visible()], 'rating')
            ->withCount(['receivedReviews as rating_count' => fn (Builder $reviews) => $reviews->visible()]);
    }

    /**
     * Business name for providers, otherwise the person's name.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn (): string => $this->business_name ?: $this->name);
    }

    /**
     * Up to two initials for the avatar, e.g. "HR" for Heng Repairs.
     */
    protected function initials(): Attribute
    {
        return Attribute::get(fn (): string => Str::of($this->display_name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode(''));
    }

    /**
     * A steady avatar colour picked from the name (same palette as the old site).
     */
    protected function avatarColor(): Attribute
    {
        return Attribute::get(function (): string {
            $palette = ['#0f6e5c', '#2c68a8', '#8a4fa3', '#c4443a', '#a8701a', '#2c7a3f', '#4b5d9a', '#b0527a'];
            $hash = 0;
            foreach (mb_str_split($this->display_name) as $character) {
                $hash = ($hash * 31 + mb_ord($character)) & 0xFFFFFFFF;
            }

            return $palette[$hash % count($palette)];
        });
    }

    /**
     * e.g. "Mon, Tue, Wed, Thu, Fri · 9:00 AM – 5:00 PM", or "Not set".
     */
    protected function workingHoursLabel(): Attribute
    {
        return Attribute::get(function (): string {
            $availability = $this->availability ?? [];
            $days = collect($availability['days'] ?? [])->sort()->values();

            if ($days->isEmpty()) {
                return 'Not set';
            }

            $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
            $time = fn (string $hhmm): string => Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');

            return $days->map(fn (int $day): string => $dayNames[$day])->implode(', ')
                .' · '.$time($availability['start']).' – '.$time($availability['end']);
        });
    }

    /**
     * Start times ("HH:MM") this provider offers on a date for a job of the given length.
     *
     * A slot is unavailable when it overlaps a pending or accepted booking, or has already started today.
     * Days off, blocked dates and past dates have no slots at all.
     *
     * @return list<array{time: string, available: bool}>
     */
    public function slotsFor(string $date, int $durationMinutes): array
    {
        $availability = $this->availability;

        if (! $this->isProvider() || empty($availability) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return [];
        }

        $day = Carbon::createFromFormat('!Y-m-d', $date);
        $now = now();

        if ($day->lt($now->copy()->startOfDay())
            || ! in_array($day->dayOfWeek, $availability['days'] ?? [])
            || in_array($date, $availability['blockedDates'] ?? [], true)) {
            return [];
        }

        $toMinutes = fn (string $time): int => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2);
        $step = max(1, (int) ($availability['slotMinutes'] ?? 0) ?: 60);
        $length = max($durationMinutes ?: $step, $step);
        $start = $toMinutes($availability['start']);
        $end = $toMinutes($availability['end']);

        $taken = $this->providerBookings()
            ->holdingSlot()
            ->whereDate('date', $date)
            ->with('service:id,duration')
            ->get()
            ->map(function (Booking $booking) use ($toMinutes, $step): array {
                $from = $toMinutes($booking->time);

                return [$from, $from + max($booking->service?->duration ?: $step, $step)];
            });

        $minutesNow = $day->isSameDay($now) ? $now->hour * 60 + $now->minute : null;

        $slots = [];
        for ($time = $start; $time + $length <= $end; $time += $step) {
            $clashes = $taken->contains(fn (array $range): bool => $time < $range[1] && $time + $length > $range[0]);
            $isPast = $minutesNow !== null && $time <= $minutesNow;

            $slots[] = [
                'time' => sprintf('%02d:%02d', intdiv($time, 60), $time % 60),
                'available' => ! $clashes && ! $isPast,
            ];
        }

        return $slots;
    }

    /**
     * This customer's completed bookings that have no review yet.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookingsToReview(): HasMany
    {
        return $this->customerBookings()
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereDoesntHave('review');
    }

    /**
     * New provider requests an admin hasn't decided on yet (not approved, not declined, not suspended), oldest first.
     */
    #[Scope]
    protected function awaitingApproval(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_PROVIDER)
            ->where('approved', false)
            ->where('declined', false)
            ->where('status', self::STATUS_ACTIVE)
            ->oldest()
            ->oldest('id');
    }
}
