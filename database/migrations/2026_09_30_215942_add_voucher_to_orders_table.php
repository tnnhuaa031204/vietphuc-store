<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration này trùng với 2026_09_30_213924_add_voucher_to_orders_table.
 * Giữ lại file để không lệch bảng `migrations` trên các máy đã chạy,
 * nhưng bỏ qua nếu các cột đã tồn tại (tránh lỗi "duplicate column").
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'voucher_id')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('user_id')
                  ->constrained('vouchers')->nullOnDelete();
            $table->string('voucher_code', 50)->nullable()->after('voucher_id');
            $table->decimal('discount_amount', 15, 2)->default(0)->after('total_amount');
        });
    }

    public function down(): void
    {
        // Không làm gì: các cột này thuộc về migration 2026_09_30_213924.
    }
};
