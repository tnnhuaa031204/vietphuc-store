<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SepayTransaction extends Model
{
    protected $fillable = [
        'sepay_id', 'gateway', 'transaction_date', 'account_number', 'code',
        'content', 'transfer_type', 'transfer_amount', 'reference_code',
        'order_id', 'note', 'payload',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
