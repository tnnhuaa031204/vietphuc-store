<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thêm các thuộc tính mô tả nội dung sản phẩm.
 * Đây là đầu vào cho phần gợi ý "sản phẩm tương tự" dựa trên nội dung (content-based).
 *
 * - color    : một hoặc nhiều màu, cách nhau bằng dấu phẩy (vd: "Lam, đen, đỏ")
 * - pattern  : họa tiết (vd: "Trống đồng Đông Sơn", "Mây như ý")
 * - occasion : dịp sử dụng, cách nhau bằng dấu phẩy (vd: "Tết, lễ hội")
 * - gender   : nam | nu | unisex
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('color', 150)->nullable()->after('material');
            $table->string('pattern', 100)->nullable()->after('color');
            $table->string('occasion', 150)->nullable()->after('pattern');
            $table->string('gender', 20)->nullable()->after('occasion');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['color', 'pattern', 'occasion', 'gender']);
        });
    }
};
