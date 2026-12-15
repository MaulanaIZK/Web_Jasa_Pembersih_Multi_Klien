<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientOrder extends Model
{
    public const MENUNGGU = 'menunggu_konfirmasi';

    public const DIKONFIRMASI = 'dikonfirmasi';

    public const SELESAI = 'selesai';

    public const DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'order_id',
        'client_id',
        'status',
        'notes',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeTahap(Builder $query, string $tahap): void
    {
        $sudahBayar = fn (Builder $q) => $q->where('payments.status', 'menunggu_verifikasi');

        match ($tahap) {
            'semua' => $query,
            'menunggu_bayar' => $query->where('status', self::MENUNGGU)->whereDoesntHave('order.payment', $sudahBayar),
            'perlu_dikonfirmasi' => $query->where('status', self::MENUNGGU)->whereHas('order.payment', $sudahBayar),
            'dijadwalkan' => $query->where('status', self::DIKONFIRMASI),
            'selesai' => $query->where('status', self::SELESAI),
            'dibatalkan' => $query->where('status', self::DIBATALKAN),
        };
    }

    // Tab di halaman Pesanan client
    public function tahap(): string
    {
        return match ($this->status) {
            self::DIKONFIRMASI => 'dijadwalkan',
            self::SELESAI => 'selesai',
            self::DIBATALKAN => 'dibatalkan',
            default => $this->order->payment?->status === 'menunggu_verifikasi'
                ? 'perlu_dikonfirmasi'
                : 'menunggu_bayar',
        };
    }
}
