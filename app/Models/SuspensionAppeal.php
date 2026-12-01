<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuspensionAppeal extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_DECLINED = 'Declined';

    protected $fillable = [
        'user_id',
        'message',
        'status',
        'decision_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    /** The student who sent the appeal. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The administrator who decided on the appeal. */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Tailwind classes for this appeal's status badge. */
    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-[#FFF8E1] text-[#946200]',
            self::STATUS_APPROVED => 'bg-emerald-100 text-emerald-800',
            self::STATUS_DECLINED => 'bg-red-100 text-red-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
