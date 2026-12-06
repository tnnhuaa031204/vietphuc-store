<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** Giá trị hợp lệ của cột gender và nhãn hiển thị tương ứng */
    public const GENDERS = [
        'nam'    => 'Nam',
        'nu'     => 'Nữ',
        'unisex' => 'Nam và nữ',
    ];

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'price', 'stock', 'material', 'image', 'is_active',
        // Thuộc tính nội dung, dùng cho gợi ý "sản phẩm tương tự"
        'color', 'pattern', 'occasion', 'gender',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }
}   