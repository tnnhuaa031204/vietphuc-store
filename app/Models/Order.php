<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 
        'voucher_id',        
        'voucher_code',      
        'discount_amount',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'total_amount',
        'payment_method',
        'payment_status',
        'order_status', 
    ];

    public function user()
    {
        return $this->belongsTo(User::class); 
    }

    public function details()
    {
        return $this->hasMany(OrderDetail::class); 
    }

    public function voucher()
    {
         return $this->belongsTo(Voucher::class);
    }

    /**
     * Nội dung chuyển khoản chuẩn của đơn hàng (webhook SePay dựa vào đây để khớp đơn)
     */
    public function transferContent(): string
    {
        return 'DH' . $this->id;
    }

    /**
     * Link ảnh QR động của SePay (đã điền sẵn số tiền + nội dung chuyển khoản)
     */
    public function sepayQrUrl(): string
    {
        // Chưa cấu hình SePay trong .env → dùng tạm ảnh QR tĩnh để không bị lỗi ảnh
        if (! config('services.sepay.bank_account') || ! config('services.sepay.bank_code')) {
            return asset('images/qr-payment.jpg');
        }

        return 'https://qr.sepay.vn/img?' . http_build_query([
            'acc'    => config('services.sepay.bank_account'),
            'bank'   => config('services.sepay.bank_code'),
            'amount' => (int) round($this->total_amount),
            'des'    => $this->transferContent(),
        ]);
    }

    /**
     * Đơn còn có thể thanh toán online: chưa thanh toán và chưa giao / chưa hủy
     */
    public function canPayOnline(): bool
    {
        return $this->payment_status !== 'paid'
            && in_array($this->order_status, ['pending', 'confirmed'], true);
    }
}
