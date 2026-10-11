<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date'          => 'Ngày bắt đầu không hợp lệ.',
            'to.date'            => 'Ngày kết thúc không hợp lệ.',
            'to.after_or_equal'  => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        // Mặc định: 30 ngày gần nhất
        $from = $request->filled('from')
            ? Carbon::parse($request->from)->startOfDay()
            : now()->subDays(29)->startOfDay();
        $to = $request->filled('to')
            ? Carbon::parse($request->to)->endOfDay()
            : now()->endOfDay();

        $base = Order::whereBetween('created_at', [$from, $to]);

        // Tổng quan
        $totalOrders = (clone $base)->count();

        $completed = (clone $base)->where('order_status', 'completed');
        $revenue        = (float) (clone $completed)->sum('total_amount');
        $completedCount = (clone $completed)->count();
        $discountTotal  = (float) (clone $completed)->sum('discount_amount');
        $avgOrder       = $completedCount > 0 ? $revenue / $completedCount : 0;

        // Đơn theo trạng thái: ['pending' => 3, ...]
        $byStatus = (clone $base)
            ->select('order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->toArray();

        // Doanh thu theo ngày (chỉ đơn hoàn tất)
        $daily = (clone $completed)
            ->select(
                DB::raw('DATE(created_at) as day'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        // Top 5 sản phẩm bán chạy (đơn hoàn tất)
        $topProducts = DB::table('order_details')
            ->join('orders', 'orders.id', '=', 'order_details.order_id')
            ->where('orders.order_status', 'completed')
            ->whereBetween('orders.created_at', [$from, $to])
            ->select(
                'order_details.product_name',
                DB::raw('SUM(order_details.quantity) as qty'),
                DB::raw('SUM(order_details.price * order_details.quantity) as amount')
            )
            ->groupBy('order_details.product_name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        return view('admin.reports.index', compact(
            'from', 'to', 'revenue', 'completedCount', 'discountTotal',
            'totalOrders', 'avgOrder', 'byStatus', 'daily', 'topProducts'
        ));
    }
}
