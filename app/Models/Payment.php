<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'attempt_number',
        'payment_method',
        'amount',
        'proof_path',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function markAsPendingVerification(): void
    {
        $this->status = 'pending_verification';
        $this->save();
    }

    public function verify(int $adminId): void
    {
        $this->status = 'verified';
        $this->verified_by = $adminId;
        $this->verified_at = now();
        $this->rejection_reason = null;
        $this->save();
    }

    public function reject(int $adminId, ?string $reason = null): void
    {
        $this->status = 'rejected';
        $this->verified_by = $adminId;
        $this->verified_at = now();
        $this->rejection_reason = $reason;
        $this->save();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->verifiedBy();
    }
}
