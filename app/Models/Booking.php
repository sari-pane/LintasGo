<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'user_id',
        'schedule_id',
        'total_passengers',
        'total_amount',
        'payment_deadline',
        'notes',
        'pickup_address',
    ];

    protected function casts(): array
    {
        return [
            'total_passengers' => 'integer',
            'total_amount' => 'decimal:2',
            'payment_deadline' => 'datetime',
        ];
    }

    public function markAsWaitingVerification(): void
    {
        $this->status = 'waiting_verification';
        $this->save();
    }

    public function markAsConfirmed(): void
    {
        $this->status = 'confirmed';
        $this->save();
    }

    public function markAsCancelled(): void
    {
        $this->status = 'cancelled';
        $this->save();
    }

    public function markAsExpired(): void
    {
        $this->status = 'expired';
        $this->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class, 'booking_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

    public function latestPayment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Payment::class, 'booking_id')->latestOfMany('attempt_number');
    }

    public function tickets(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, BookingSeat::class, 'booking_id', 'booking_seat_id');
    }
}
