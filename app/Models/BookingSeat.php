<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingSeat extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'schedule_id',
        'seat_id',
        'passenger_name',
        'passenger_phone',
    ];

    public function allocateSeatKey(): void
    {
        $this->active_seat_key = "{$this->schedule_id}-{$this->seat_id}";
    }

    public function releaseSeatKey(): void
    {
        $this->active_seat_key = null;
        $this->save();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class, 'seat_id');
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(Ticket::class, 'booking_seat_id');
    }
}
