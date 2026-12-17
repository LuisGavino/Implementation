<?php

namespace App;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Currency;

class Booking extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'confirmed', 'cancelled', 'completed'];

    /**
     * Statuses whose total_price counts as revenue. Pending bookings are not
     * yet earned and cancelled bookings never will be.
     */
    public const REVENUE_STATUSES = ['confirmed', 'completed'];

    protected $fillable = [
        'user_id',
        'destination_id',
        'travel_date',
        'guests',
        'total_price',
        'status',
        'notes',
    ];

    protected $casts = [
        'travel_date' => 'date',
        'total_price' => 'decimal:2',
        'guests' => 'integer',
    ];

    protected static function newFactory()
    {
        return BookingFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destinations::class, 'destination_id');
    }

    /**
     * Total price formatted in the application currency, e.g. "₱7,500.00".
     */
    public function getFormattedTotalPriceAttribute(): string
    {
        return Currency::format($this->total_price);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeEarned($query)
    {
        return $query->whereIn('status', self::REVENUE_STATUSES);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('travel_date', '>=', now()->toDateString());
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
