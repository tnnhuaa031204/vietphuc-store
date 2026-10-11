<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SepayTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SePayWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // 1. Xác thực API Key (header: Authorization: Apikey <token>)
        $token = (string) config('services.sepay.webhook_token');
        $given = (string) $request->header('Authorization');

        if ($token === '' || ! hash_equals('Apikey ' . $token, $given)) {
            Log::warning('SePay webhook: Unauthorized');
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        Log::info('SePay webhook received', $data);

        // 2. Phải có id giao dịch
        $sepayId = $data['id'] ?? null;
        if (! $sepayId) {
            return response()->json(['success' => true]);
        }

        // 3. Chỉ xử lý tiền vào
        if (($data['transferType'] ?? '') !== 'in') {
            return response()->json(['success' => true]);
        }

        DB::transaction(function () use ($data, $sepayId) {

            // 4. Chống xử lý trùng (SePay có thể gọi lại khi không nhận được phản hồi)
            if (SepayTransaction::where('sepay_id', $sepayId)->exists()) {
                return;
            }

            $amount  = (float) ($data['transferAmount'] ?? 0);
            $content = (string) ($data['content'] ?? '');
            $code    = (string) ($data['code'] ?? '');

            $tx = SepayTransaction::create([
                'sepay_id'         => $sepayId,
                'gateway'          => $data['gateway'] ?? null,
                'transaction_date' => $data['transactionDate'] ?? null,
                'account_number'   => $data['accountNumber'] ?? null,
                'code'             => $code ?: null,
                'content'          => $content,
                'transfer_type'    => $data['transferType'] ?? null,
                'transfer_amount'  => $amount,
                'reference_code'   => $data['referenceCode'] ?? null,
                'payload'          => $data,
            ]);

            // 5. Tìm mã đơn hàng: ưu tiên trường code, sau đó tới nội dung chuyển khoản (VD: "DH12")
            $orderId = null;
            if (preg_match('/DH(\d+)/i', $code, $m) || preg_match('/DH(\d+)/i', $content, $m)) {
                $orderId = (int) $m[1];
            }

            if (! $orderId) {
                $tx->update(['note' => 'no_order_code']);
                return;
            }

            // Khóa dòng đơn hàng để tránh 2 webhook cùng lúc
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order) {
                $tx->update(['note' => 'order_not_found']);
                Log::warning('SePay webhook: Order not found', ['order_id' => $orderId]);
                return;
            }

            $tx->order_id = $order->id;

            if ($order->payment_method !== 'qr') {
                $tx->update(['note' => 'not_qr_order']);
                return;
            }

            if ($order->order_status === 'cancelled') {
                $tx->update(['note' => 'order_cancelled']);
                Log::warning('SePay webhook: Payment for cancelled order', ['order_id' => $order->id]);
                return;
            }

            if ($order->payment_status === 'paid') {
                $tx->update(['note' => 'already_paid']);
                return;
            }

            // 6. Kiểm tra số tiền
            if ($amount + 0.01 < (float) $order->total_amount) {
                $tx->update(['note' => 'amount_mismatch']);
                Log::warning('SePay webhook: Amount mismatch', [
                    'order_id' => $order->id,
                    'expected' => $order->total_amount,
                    'received' => $amount,
                ]);
                return;
            }

            // 7. Đủ tiền → đã thanh toán; đơn đang chờ thì chuyển sang đã xác nhận
            $update = ['payment_status' => 'paid'];
            if ($order->order_status === 'pending') {
                $update['order_status'] = 'confirmed';
            }
            $order->update($update);

            $tx->update(['note' => 'matched']);
            Log::info('SePay webhook: Order paid', ['order_id' => $order->id]);
        });

        // 8. BẮT BUỘC trả về đúng định dạng này (HTTP 200 + success=true)
        return response()->json(['success' => true]);
    }
}
