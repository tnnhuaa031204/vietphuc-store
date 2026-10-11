<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đánh Giá Của Tôi - Hoa Nghiêm Việt Phục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Montserrat:wght@300;500;700&display=swap" rel="stylesheet">
    <style>
        body { background-color: #fdfbf7; font-family: 'Montserrat', sans-serif; color: #2c2c2c; min-height: 100vh; display: flex; flex-direction: column; }
        h1, h2, h3, h4, h5 { font-family: 'Merriweather', serif; }
        .header-title { color: #6b1110; font-weight: bold; border-bottom: 2px solid #d4af37; display: inline-block; padding-bottom: 5px; }
        .review-card { background: #fff; border: 1px solid #e0d8c3; border-radius: 8px; }
        .review-card .product-link { color: #6b1110; font-weight: 700; text-decoration: none; }
        .review-card .product-link:hover { text-decoration: underline; }
        .stars { color: #d4af37; white-space: nowrap; }
        .btn-gold-outline { color: #6b1110; border: 1px solid #6b1110; font-weight: 600; }
        .btn-gold-outline:hover { background-color: #6b1110; color: #f3e5ab; }
        .comment { white-space: pre-line; word-break: break-word; }
    </style>
</head>
<body>

    @include('partials.navbar')

    <div class="container py-5 flex-grow-1" style="max-width: 900px;">

        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h3 class="header-title m-0">ĐÁNH GIÁ CỦA TÔI</h3>
            <a href="{{ route('products.index') }}" class="btn btn-gold-outline">Tiếp tục mua sắm</a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @forelse($reviews as $review)
            <div class="review-card p-3 p-md-4 mb-3 shadow-sm">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        @if($review->product)
                            <a href="{{ route('products.show', $review->product->slug) }}" class="product-link">
                                {{ $review->product->name }}
                            </a>
                        @else
                            <span class="text-muted">Sản phẩm không còn tồn tại</span>
                        @endif
                    </div>

                    <small class="text-muted">
                        <i class="bi bi-clock me-1"></i>{{ $review->created_at?->format('d/m/Y H:i') }}
                    </small>
                </div>

                <div class="stars mb-2">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                    @endfor
                    <span class="text-muted ms-1" style="font-size: .85rem;">({{ $review->rating }}/5)</span>
                </div>

                <p class="comment mb-2">{{ $review->comment ?: 'Bạn không để lại nhận xét.' }}</p>

                @unless($review->is_visible)
                    <span class="badge bg-secondary">
                        <i class="bi bi-eye-slash me-1"></i>Đang bị ẩn khỏi trang sản phẩm
                    </span>
                @endunless

            </div>
        @empty
            <div class="review-card text-center text-muted py-5">
                Bạn chưa có đánh giá nào.
            </div>
        @endforelse

        @if($reviews->hasPages())
            <div class="mt-4">{{ $reviews->links('pagination::bootstrap-5') }}</div>
        @endif

    </div>

</body>
</html>
