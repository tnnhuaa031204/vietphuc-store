<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sepay_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sepay_id')->unique();      // id giao dịch bên SePay → chống xử lý trùng
            $table->string('gateway')->nullable();                 // Ngân hàng
            $table->string('transaction_date')->nullable();
            $table->string('account_number')->nullable();
            $table->string('code')->nullable();                    // Mã thanh toán SePay nhận diện
            $table->text('content')->nullable();                   // Nội dung chuyển khoản
            $table->string('transfer_type', 10)->nullable();       // in | out
            $table->decimal('transfer_amount', 15, 2)->default(0);
            $table->string('reference_code')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();                    // matched | order_not_found | amount_mismatch | ...
            $table->json('payload')->nullable();                   // dữ liệu gốc
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepay_transactions');
    }
};
