<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'order_id',
        'dpp',
        'discount_b2b',
        'shipping_cost',
        'ppn_amount',
        'pph23_amount',
        'emeterai_amount',
        'grand_total',
        'va_number',
        'payment_method',
        'payment_status',
        'due_at',
        'paid_at',
        'qr_pass_code',
    ];

    protected function casts(): array
    {
        return [
            'dpp' => 'decimal:2',
            'discount_b2b' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'ppn_amount' => 'decimal:2',
            'pph23_amount' => 'decimal:2',
            'emeterai_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Generate nomor invoice unik dengan pengecekan langsung ke tabel `invoices`
     * agar tidak pernah memicu SQLSTATE[23505] (invoices_invoice_number_unique).
     */
    public static function generateUniqueInvoiceNumber(?Order $order = null, string $prefix = 'INV-PNJ'): string
    {
        $seq = max(1, (int) ($order?->id ?? 0), (int) (self::query()->max('id') ?? 0) + 1);
        $datePart = now()->format('Ymd');
        $yearPart = now()->format('Y');
        $attempts = 0;

        do {
            $suffix = $attempts >= 100 ? ('-' . strtoupper(Str::random(4))) : '';

            if ($prefix === 'BLU') {
                $candidate = sprintf('INV/%s/BLU-%04d%s', $yearPart, $seq, $suffix);
            } else {
                $candidate = sprintf('%s-%s-%04d%s', $prefix, $datePart, $seq, $suffix);
            }

            $seq++;
            $attempts++;
        } while (self::where('invoice_number', $candidate)->exists());

        return $candidate;
    }
}
