<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentAccount extends Model
{
    use HasFactory;

    public const TYPE_BANK = 'bank';
    public const TYPE_QRIS = 'qris';

    protected $fillable = [
        'type', 'provider_name', 'account_number', 'account_name',
        'merchant_city', 'qris_payload', 'instructions', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBank(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_BANK);
    }

    public function scopeQris(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_QRIS);
    }

        public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('provider_name');
    }

    /** QRIS yang sedang aktif (hanya satu yang boleh aktif dalam satu waktu). */
    public static function activeQris(): ?self
    {
        return static::query()->active()->qris()->ordered()->first();
    }

    public function isQris(): bool
    {
        return $this->type === self::TYPE_QRIS;
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payment_account_id');
    }
}