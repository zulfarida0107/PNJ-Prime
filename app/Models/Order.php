<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'order_code',
        'user_id',
        'segment',
        'order_type',
        'status',
        'booking_date',
        'booking_slot',
        'attachment_path',
        'notes',
        'shipping_address',
        'estimasi_hari',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'estimasi_hari' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    /**
     * Deteksi apakah pesanan menggunakan pengiriman kurir/ekspedisi (mis. JNE Reguler).
     */
    public function isCourierDelivery(): bool
    {
        if ($this->order_type === 'lab_reservation') {
            return false;
        }

        if ((float) ($this->invoice?->shipping_cost ?? 0) > 0) {
            return true;
        }

        return Str::contains(Str::lower((string) ($this->notes ?? '')), ['jne', 'ekspedisi', 'pengiriman']);
    }

    /**
     * Nomor resi otomatis untuk pengiriman ekspedisi JNE Reguler.
     */
    public function courierTrackingNumber(): string
    {
        $year = $this->created_at ? $this->created_at->format('Y') : now()->format('Y');

        return 'JNE-PNJ-' . $year . '-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
