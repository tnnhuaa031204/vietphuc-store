<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Đánh Giá - Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background-color: #6b1110; color: #fff; }
        .sidebar a { color: #f3e5ab; text-decoration: none; padding: 10px 15px; display: block; border-radius: 4px; }
        .sidebar a:hover, .sidebar a.active { background-color: #8b0000; color: #fff; }
        .sidebar .menu-heading {
            color: #d1a153; font-size: 0.75rem; text-transform: uppercase;
            font-weight: bold; margin-top: 15px; margin-bottom: 5px; padding-left: 15px;
        }
        .stat-card { border: 0; border-left: 5px solid #d4af37; }
        .stat-card .stat-label { font-size: .85rem; color: #6c757d; text-transform: uppercase; font-weight: 600; }
        .stat-card .stat-value { color: #6b1110; font-weight: 700; }
        .stars { color: #d4af37; white-space: nowrap; }
        .comment-cell { max-width: 380px; white-space: pre-line; word-break: break-word; }
        tr.review-hidden { opacity: .55; }
    </style>
</head>

<body>
<div class="d-flex">

    {{-- ================= SIDEBAR ================= --}}
    <div class="sidebar p-3" style="width: 260px;">

        <h4 class="fw-bold mb-4 text-warning text-center">HOA NGHIÊM ADMIN</h4>

        <a href="{{ route('admin.dashboard') }}" class="mb-1">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>

        <div class="menu-heading">Báo cáo</div>
        <a href="{{ route('admin.reports.index') }}" class="mb-1">
            <i class="bi bi-graph-up-arrow me-2"></i> Báo cáo thống kê
        </a>

        <div class="menu-heading">Quản lý đơn hàng</div>
        <a href="{{ route('admin.orders.index') }}" class="mb-1">
            <i class="bi bi-cart-check me-2"></i> Quản lý đơn hàng
        </a>

        <div class="menu-heading">Quản lý sản phẩm</div>
        <a href="{{ route('admin.products.index') }}" class="mb-1">
            <i class="bi bi-box-seam me-2"></i> Sản phẩm
        </a>

        <a href="{{ route('admin.reviews.index') }}" class="mb-1 active">
            <i class="bi bi-star me-2"></i>
            Đánh giá
        </a>

        <div class="menu-heading">Quản lý Voucher</div>
        <a href="{{ route('admin.vouchers.index') }}" class="mb-1">
            <i class="bi bi-ticket-perforated me-2"></i> Voucher
        </a>

        <div class="menu-heading">Hệ thống</div>
        <a href="{{ route('products.index') }}" class="mb-1" target="_blank">
            <i class="bi bi-house me-2"></i> Xem Trang chủ
        </a>

        <hr class="text-warning">

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-warning w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Đăng xuất
            </button>
        </form>
    </div>



    {{-- ================= MAIN CONTENT ================= --}}
    <div class="p-4 flex-grow-1">

        <div class="mb-4">
            <h2 class="fw-bold mb-1" style="color: #6b1110;">QUẢN LÝ ĐÁNH GIÁ</h2>
            <p class="mb-0 text-muted">Xem, ẩn/hiện hoặc xóa đánh giá của khách hàng theo từng sản phẩm</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        {{-- Thẻ tổng quan --}}
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-chat-square-text me-1"></i> Tổng đánh giá</div>
                    <div class="stat-value fs-3">{{ $totalReviews }}</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-star-fill me-1"></i> Điểm trung bình (đang hiển thị)</div>
                    <div class="stat-value fs-3">{{ number_format($avgRating, 1) }} / 5</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-eye-slash me-1"></i> Đang bị ẩn</div>
                    <div class="stat-value fs-3">{{ $hiddenReviews }}</div>
                </div>
            </div>
        </div>

        {{-- Bộ lọc --}}
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.reviews.index') }}" class="row g-2 align-items-end">

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold mb-1">Sản phẩm</label>
                        <select name="product_id" class="form-select">
                            <option value="">Tất cả sản phẩm</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold mb-1">Số sao</label>
                        <select name="rating" class="form-select">
                            <option value="">Tất cả</option>
                            @for($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ request('rating') == $i ? 'selected' : '' }}>{{ $i }} sao</option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-lg-2 col-md-6">
                        <label class="form-label fw-semibold mb-1">Trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="">Tất cả</option>
                            <option value="visible" {{ request('status') === 'visible' ? 'selected' : '' }}>Đang hiển thị</option>
                            <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Đã ẩn</option>
                        </select>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold mb-1">Từ khóa</label>
                        <input type="text" name="q" class="form-control" placeholder="Nội dung / tên khách hàng"
                               value="{{ request('q') }}">
                    </div>

                    <div class="col-lg-2">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning fw-bold flex-fill">
                                <i class="bi bi-funnel me-1"></i> Lọc
                            </button>
                            <a href="{{ route('admin.reviews.index') }}" class="btn btn-outline-secondary" title="Xóa lọc">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        </div>
                    </div>

                </form>
            </div>
        </div>

        {{-- Danh sách --}}
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Khách hàng</th>
                                <th>Đánh giá</th>
                                <th>Nội dung</th>
                                <th>Ngày</th>
                                <th>Trạng thái</th>
                                <th class="text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reviews as $review)
                                <tr class="{{ $review->is_visible ? '' : 'review-hidden' }}">

                                    <td>
                                        @if($review->product)
                                            <a href="{{ route('admin.reviews.index', ['product_id' => $review->product_id]) }}"
                                               class="fw-semibold text-decoration-none" style="color:#6b1110;">
                                                {{ $review->product->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">Sản phẩm đã xóa</span>
                                        @endif
                                    </td>

                                    <td>{{ $review->user->name ?? 'Khách hàng' }}</td>

                                    <td>
                                        <span class="stars">
                                            @for($i = 1; $i <= 5; $i++)
                                                <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                            @endfor
                                        </span>
                                    </td>

                                    <td class="comment-cell">
                                        {{ $review->comment ?: '—' }}
                                    </td>

                                    <td class="text-nowrap">{{ $review->created_at?->format('d/m/Y H:i') }}</td>

                                    <td>
                                        @if($review->is_visible)
                                            <span class="badge bg-success">Hiển thị</span>
                                        @else
                                            <span class="badge bg-secondary">Đã ẩn</span>
                                        @endif
                                    </td>

                                    <td class="text-center text-nowrap">
                                        <form action="{{ route('admin.reviews.toggle', $review) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm {{ $review->is_visible ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                    title="{{ $review->is_visible ? 'Ẩn đánh giá' : 'Hiện đánh giá' }}">
                                                <i class="bi {{ $review->is_visible ? 'bi-eye-slash' : 'bi-eye' }}"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Xóa vĩnh viễn đánh giá này?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Xóa đánh giá">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>

                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Không có đánh giá nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($reviews->hasPages())
                <div class="card-footer bg-white">
                    {{ $reviews->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
