<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'user_id', 'rating', 'comment', 'is_visible'];

    protected $casts = [
        'is_visible' => 'boolean',
    ];

    /**
     * Chỉ lấy đánh giá đang được hiển thị công khai
     */
    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /**
     * Mỗi đánh giá thuộc về 1 người dùng (User)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mỗi đánh giá thuộc về 1 sản phẩm (Product)
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
