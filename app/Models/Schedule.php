<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'route_id',
        'vehicle_id',
        'driver_id',
        'departure_time',
        'arrival_time',
        'price',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'departure_time' => 'datetime',
            'arrival_time' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    /**
     * Get the route of the schedule.
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class, 'route_id');
    }

    /**
     * Get the assigned vehicle.
     */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /**
     * Get the assigned driver.
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    /**
     * Get bookings made for this schedule.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'schedule_id');
    }

    /**
     * Get booking seats reserved in this schedule.
     */
    public function bookingSeats(): HasMany
    {
        return $this->hasMany(BookingSeat::class, 'schedule_id');
    }

    /**
     * Generate a signed QR check-in token for this schedule.
     */
    public function checkInToken(): string
    {
        $scheduleId = (int) $this->getKey();
        if ($scheduleId <= 0) {
            throw new \LogicException('Schedule ID is required to generate a check-in token.');
        }

        return sprintf('LG1.%d.%s', $scheduleId, self::signCheckInPayload($scheduleId));
    }

    /**
     * Verify a vehicle QR check-in token and return the schedule ID, or null if invalid.
     */
    public static function scheduleIdFromCheckInToken(string $payload): ?int
    {
        if ((string) config('app.key') === '') {
            return null;
        }

        if (! preg_match('/\ALG1\.([1-9]\d*)\.([0-9a-f]{32})\z/', trim($payload), $matches)) {
            return null;
        }

        $scheduleId = (int) $matches[1];
        $expected = self::signCheckInPayload($scheduleId);

        if (! hash_equals($expected, $matches[2])) {
            return null;
        }

        return $scheduleId;
    }

    private static function signCheckInPayload(int $scheduleId): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new \RuntimeException('Application key is not configured.');
        }

        return substr(hash_hmac('sha256', "LG1.{$scheduleId}", $key), 0, 32);
    }
}
