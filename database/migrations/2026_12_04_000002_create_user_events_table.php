<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ghi lại hành vi người dùng trên website (xem sản phẩm, thêm giỏ hàng, tìm kiếm).
 * Dữ liệu này phục vụ phân tích và đánh giá hệ thống gợi ý.
 *
 * session_id lưu dạng băm (sha256), không lưu mã phiên thật.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id', 64)->nullable()->index();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 30);
            $table->string('keyword', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['event_type', 'created_at']);
            $table->index(['product_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_events');
    }
};
