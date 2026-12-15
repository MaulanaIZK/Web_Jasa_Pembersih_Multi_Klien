<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'tracking_token',
        'location_address',
        'location_description',
        'location_photo_url',
        'scheduled_at',
        'status',
        'total_amount',
        'tax_amount',
        'service_fee',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'total_amount' => 'integer',
            'tax_amount' => 'integer',
            'service_fee' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clientOrders(): HasMany
    {
        return $this->hasMany(ClientOrder::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
