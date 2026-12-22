<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * A customer's request for a provider's service at a date and time.
 *
 * @property list<array{status: string, at: string, note: string}> $history
 */
#[Fillable([
    'customer_id', 'provider_id', 'service_id', 'price', 'date', 'time',
    'phone', 'location', 'lat', 'lng', 'notes', 'status', 'history',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Statuses that still hold the provider's time slot.
     *
     * @var list<string>
     */
    public const HOLDS_SLOT = [self::STATUS_PENDING, self::STATUS_ACCEPTED];

    /**
     * Status changes a provider may make, with the note recorded in the history: [from => [to => note]].
     *
     * @var array<string, array<string, string>>
     */
    public const PROVIDER_ACTIONS = [
        self::STATUS_PENDING => [self::STATUS_ACCEPTED => '', self::STATUS_REJECTED => ''],
        self::STATUS_ACCEPTED => [self::STATUS_COMPLETED => '', self::STATUS_CANCELLED => 'Cancelled by provider'],
    ];

    /**
     * Saved as the location when the customer only pinned their current location.
     */
    public const PINNED_LOCATION_LABEL = 'Customer’s current location (pinned)';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'price' => 'decimal:2',
            'lat' => 'float',
            'lng' => 'float',
            'history' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'provider_id');
    }

    /**
     * The booked service; null once the provider has deleted it.
     *
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return HasOne<Review, $this>
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Whether the customer shared an exact location with "Use my current location".
     */
    public function hasExactLocation(): bool
    {
        return $this->lat !== null && $this->lng !== null;
    }

    /**
     * Pending or accepted: still going ahead, so it holds the slot and can be cancelled.
     */
    public function isUpcoming(): bool
    {
        return in_array($this->status, self::HOLDS_SLOT, true);
    }

    /**
     * Completed and not reviewed yet.
     */
    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_COMPLETED && $this->review === null;
    }

    /**
     * Change the status and record the change in the history.
     */
    public function transitionTo(string $status, string $note = ''): void
    {
        $this->status = $status;
        $this->history = [...($this->history ?? []), ['status' => $status, 'at' => now()->toIso8601String(), 'note' => $note]];
        $this->save();
    }

    /**
     * Short reference shown to people, e.g. "#000042".
     */
    protected function reference(): Attribute
    {
        return Attribute::get(fn (): string => '#'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT));
    }

    /**
     * e.g. "9:00 AM". MySQL returns times as "09:00:00", SQLite as "09:00".
     */
    protected function timeLabel(): Attribute
    {
        return Attribute::get(fn (): string => Carbon::createFromFormat('H:i', substr((string) $this->time, 0, 5))->format('g:i A'));
    }

    /**
     * What to put on a map: "lat,lng" when the customer pinned their location, otherwise the typed address.
     */
    protected function mapQuery(): Attribute
    {
        return Attribute::get(fn (): string => $this->hasExactLocation()
            ? sprintf('%.6F,%.6F', $this->lat, $this->lng)
            : (string) $this->location);
    }

    /**
     * Google Maps link to the pinned spot, or a search for the typed address.
     */
    protected function mapUrl(): Attribute
    {
        return Attribute::get(fn (): string => 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->map_query));
    }

    /**
     * Bookings that still hold the provider's time slot (pending or accepted).
     */
    #[Scope]
    protected function holdingSlot(Builder $query): Builder
    {
        return $query->whereIn('status', self::HOLDS_SLOT);
    }
}
