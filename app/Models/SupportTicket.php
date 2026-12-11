<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    /** @var array<string, string> */
    public const STATUSES = [
        'open' => 'Baru',
        'in_progress' => 'Diproses',
        'answered' => 'Sudah dijawab',
        'closed' => 'Ditutup',
    ];

    /** @var array<string, string> */
    public const CATEGORIES = [
        'pesanan' => 'Pesanan',
        'pembayaran' => 'Pembayaran',
        'akun' => 'Akun & profil',
        'teknis' => 'Kendala teknis',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'user_id',
        'requester_role',
        'category',
        'subject',
        'message',
        'status',
        'last_reply_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'last_reply_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->orderBy('created_at');
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}