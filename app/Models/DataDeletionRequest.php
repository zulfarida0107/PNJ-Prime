<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataDeletionRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'data_deletion_requests';

    protected $fillable = [
        'user_id',
        'reason',
        'status',
        'admin_notes',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Pemohon pada tabel `users` (menyertakan akun yang sudah soft-deleted/dianonimkan
     * agar riwayat pengajuan UU PDP tetap tampil aman tanpa error null).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id')->withTrashed();
    }

    /**
     * Admin RTPU yang memproses pengajuan.
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'processed_by')->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Verifikasi Admin RTPU',
            self::STATUS_APPROVED => 'Disetujui & Dianonimkan',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}
