<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    // ==========================================
    // DANH SÁCH ĐÁNH GIÁ (lọc theo sản phẩm, số sao, trạng thái, từ khóa)
    // ==========================================
    public function index(Request $request)
    {
        $request->validate([
            'product_id' => ['nullable', 'integer'],
            'rating'     => ['nullable', 'integer', 'between:1,5'],
            'status'     => ['nullable', 'in:visible,hidden'],
            'q'          => ['nullable', 'string', 'max:100'],
        ]);

        $query = Review::with(['user', 'product'])->latest();

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }
        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }
        if ($request->status === 'visible') {
            $query->where('is_visible', true);
        } elseif ($request->status === 'hidden') {
            $query->where('is_visible', false);
        }
        if ($request->filled('q')) {
            $kw = $request->q;
            $query->where(function ($q) use ($kw) {
                $q->where('comment', 'like', "%{$kw}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$kw}%"));
            });
        }

        $reviews  = $query->paginate(10)->withQueryString();
        $products = Product::orderBy('name')->get(['id', 'name']);

        // Số liệu tổng quan
        $totalReviews  = Review::count();
        $hiddenReviews = Review::where('is_visible', false)->count();
        $avgRating     = (float) Review::where('is_visible', true)->avg('rating');

        return view('admin.reviews.index', compact(
            'reviews', 'products', 'totalReviews', 'hiddenReviews', 'avgRating'
        ));
    }

    // ==========================================
    // ẨN / HIỆN ĐÁNH GIÁ
    // ==========================================
    public function toggle(Review $review)
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        return back()->with(
            'success',
            $review->is_visible ? 'Đã hiển thị lại đánh giá.' : 'Đã ẩn đánh giá khỏi trang sản phẩm.'
        );
    }

    // ==========================================
    // XÓA ĐÁNH GIÁ
    // ==========================================
    public function destroy(Review $review)
    {
        $review->delete();

        return back()->with('success', 'Đã xóa đánh giá.');
    }
}
