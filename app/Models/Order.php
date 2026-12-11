<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'invoice_number',
        'total_amount',
        'paid_amount',
        'change_amount',
        'payment_method',
        'discount_amount',
        'payment_status',
        'snap_token',
    ];

    // Opsi paling rapi di app/Models/Order.php
    protected $casts = [
        'total_amount' => 'float',
        'discount_amount' => 'float',
        'paid_amount' => 'float',
        'change_amount' => 'float',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
