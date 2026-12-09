<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Route extends Model
{
    use HasFactory;

    protected $fillable = [
        'origin',
        'destination',
        'distance_km',
        'estimated_duration_minutes',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:2',
            'estimated_duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'route_id');
    }

    public function getOriginCityAttribute(): string
    {
        return $this->origin;
    }

    public function getDestinationCityAttribute(): string
    {
        return $this->destination;
    }

    public function getEstimatedDurationAttribute(): string
    {
        $minutes = (int) $this->estimated_duration_minutes;
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            return "± {$hours} Jam {$mins} Menit";
        }
        if ($hours > 0) {
            return "± {$hours} Jam";
        }

        return "± {$mins} Menit";
    }
}
