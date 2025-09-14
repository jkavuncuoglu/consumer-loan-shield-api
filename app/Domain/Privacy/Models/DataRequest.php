<?php

namespace App\Domain\Privacy\Models;

use App\Domain\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DataRequest extends Model
{
    use HasFactory;

    public const TYPE_EXPORT = 'export';
    public const TYPE_DELETION = 'deletion';

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'requested_at',
        'processed_at',
        'completed_at',
        'file_path',
        'notes',
        'ip_address',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeExports($query)
    {
        return $query->where('type', self::TYPE_EXPORT);
    }

    public function scopeDeletions($query)
    {
        return $query->where('type', self::TYPE_DELETION);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeFailed($query)
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isExport(): bool
    {
        return $this->type === self::TYPE_EXPORT;
    }

    public function isDeletion(): bool
    {
        return $this->type === self::TYPE_DELETION;
    }

    public function markAsProcessing(): void
    {
        $this->update([
            'status' => self::STATUS_PROCESSING,
            'processed_at' => now(),
        ]);
    }

    public function markAsCompleted(?string $filePath = null): void
    {
        $this->update([
            'status' => self::STATUS_COMPLETED,
            'completed_at' => now(),
            'file_path' => $filePath,
        ]);
    }

    public function markAsFailed(string $notes): void
    {
        $this->update([
            'status' => self::STATUS_FAILED,
            'notes' => $notes,
        ]);
    }
}
