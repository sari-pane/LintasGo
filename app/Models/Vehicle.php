<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'plate_number',
        'brand',
        'total_seats',
        'facility',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_seats' => 'integer',
        ];
    }

    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class, 'vehicle_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'vehicle_id');
    }
}
