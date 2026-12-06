<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Một hành vi của người dùng trên website (xem sản phẩm, thêm giỏ hàng, tìm kiếm).
 */
class UserEvent extends Model
{
    public const VIEW = 'view';
    public const ADD_TO_CART = 'add_to_cart';
    public const SEARCH = 'search';

    // Bảng chỉ có created_at
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'session_id', 'product_id', 'event_type', 'keyword'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Ghi một sự kiện. Việc ghi log không bao giờ được làm hỏng trang web,
     * nên mọi lỗi chỉ được báo cáo (log) rồi bỏ qua.
     *
     * Bỏ qua sự kiện của quản trị viên để không làm nhiễu dữ liệu.
     */
    public static function record(string $type, ?int $productId = null, ?string $keyword = null): void
    {
        try {
            if (auth()->user()?->role === 'admin') {
                return;
            }

            static::create([
                'user_id'    => auth()->id(),
                // Chỉ lưu bản băm, không lưu mã phiên thật
                'session_id' => hash('sha256', session()->getId()),
                'product_id' => $productId,
                'event_type' => $type,
                'keyword'    => $keyword !== null ? mb_substr($keyword, 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
