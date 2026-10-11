<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Báo cáo thống kê - Hoa Nghiêm Việt Phục</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        body { background-color: #f8f9fa; }

        .sidebar { min-height: 100vh; background-color: #6b1110; color: #fff; }
        .sidebar a {
            color: #f3e5ab; text-decoration: none; padding: 10px 15px;
            display: block; border-radius: 4px;
        }
        .sidebar a:hover, .sidebar a.active { background-color: #8b0000; color: #fff; }
        .sidebar .menu-heading {
            color: #d1a153; font-size: 0.75rem; text-transform: uppercase;
            font-weight: bold; margin-top: 15px; margin-bottom: 5px; padding-left: 15px;
        }

        .stat-card { border: 0; border-left: 5px solid #d4af37; }
        .stat-card .stat-label { font-size: .85rem; color: #6c757d; text-transform: uppercase; font-weight: 600; }
        .stat-card .stat-value { color: #6b1110; font-weight: 700; }
        .chart-box { position: relative; height: 320px; }

        @media print {
            .sidebar, .no-print { display: none !important; }
            body { background: #fff; }
        }
    </style>
</head>

<body>
@php
    // Nhãn tiếng Việt cho trạng thái đơn hàng
    $statusLabels = [
        'pending'   => 'Chờ xử lý',
        'confirmed' => 'Đã xác nhận',
        'shipping'  => 'Đang giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];
    $statusColors = [
        'pending'   => '#ffc107',
        'confirmed' => '#0dcaf0',
        'shipping'  => '#0d6efd',
        'completed' => '#198754',
        'cancelled' => '#dc3545',
    ];

    $statusChartLabels = [];
    $statusChartData   = [];
    $statusChartColors = [];
    foreach ($byStatus as $status => $total) {
        $statusChartLabels[] = $statusLabels[$status] ?? $status;
        $statusChartData[]   = $total;
        $statusChartColors[] = $statusColors[$status] ?? '#6c757d';
    }

    $money = fn ($n) => number_format($n, 0, ',', '.') . 'đ';
@endphp

<div class="d-flex">

    {{-- ================= SIDEBAR ================= --}}
    <div class="sidebar p-3" style="width: 260px;">

        <h4 class="fw-bold mb-4 text-warning text-center">HOA NGHIÊM ADMIN</h4>

        <a href="{{ route('admin.dashboard') }}" class="mb-1">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>

        <div class="menu-heading">Báo cáo</div>
        <a href="{{ route('admin.reports.index') }}" class="mb-1 active">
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

        <a href="{{ route('admin.reviews.index') }}" class="mb-1">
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

        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold mb-1" style="color: #6b1110;">BÁO CÁO THỐNG KÊ</h2>
                <p class="mb-0 text-muted">
                    Từ <strong>{{ $from->format('d/m/Y') }}</strong>
                    đến <strong>{{ $to->format('d/m/Y') }}</strong>
                    &middot; Doanh thu chỉ tính các đơn <strong>hoàn tất</strong>
                </p>
            </div>

            <button type="button" class="btn btn-outline-secondary no-print" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In báo cáo
            </button>
        </div>

        {{-- Lỗi validate ngày --}}
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- ================= BỘ LỌC ================= --}}
        <div class="card shadow-sm border-0 mb-4 no-print">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end">

                    <div class="col-md-3">
                        <label class="form-label fw-semibold mb-1">Từ ngày</label>
                        <input type="date" name="from" class="form-control"
                               value="{{ $from->toDateString() }}">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold mb-1">Đến ngày</label>
                        <input type="date" name="to" class="form-control"
                               value="{{ $to->toDateString() }}">
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-warning fw-bold w-100">
                            <i class="bi bi-funnel me-1"></i> Xem báo cáo
                        </button>
                    </div>

                    <div class="col-md-4 d-flex gap-2 flex-wrap justify-content-md-end">
                        <a class="btn btn-sm btn-outline-secondary"
                           href="{{ route('admin.reports.index', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}">
                            7 ngày
                        </a>
                        <a class="btn btn-sm btn-outline-secondary"
                           href="{{ route('admin.reports.index', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}">
                            30 ngày
                        </a>
                        <a class="btn btn-sm btn-outline-secondary"
                           href="{{ route('admin.reports.index', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]) }}">
                            Tháng này
                        </a>
                    </div>
                </form>
            </div>
        </div>


        {{-- ================= THẺ TỔNG QUAN ================= --}}
        <div class="row g-3 mb-4">

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-cash-coin me-1"></i> Doanh thu</div>
                    <div class="stat-value fs-3">{{ $money($revenue) }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-bag-check me-1"></i> Đơn hoàn tất / Tổng đơn</div>
                    <div class="stat-value fs-3">{{ $completedCount }} / {{ $totalOrders }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-receipt me-1"></i> Giá trị TB mỗi đơn</div>
                    <div class="stat-value fs-3">{{ $money($avgOrder) }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="stat-label"><i class="bi bi-ticket-perforated me-1"></i> Tiền đã giảm (voucher)</div>
                    <div class="stat-value fs-3">{{ $money($discountTotal) }}</div>
                </div>
            </div>

        </div>


        {{-- ================= BIỂU ĐỒ ================= --}}
        <div class="row g-3 mb-4">

            <div class="col-lg-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white fw-bold">
                        <i class="bi bi-graph-up me-1"></i> Doanh thu theo ngày
                    </div>
                    <div class="card-body">
                        @if($daily->isEmpty())
                            <div class="text-center text-muted py-5">
                                Chưa có đơn hoàn tất trong khoảng thời gian này.
                            </div>
                        @else
                            <div class="chart-box"><canvas id="revenueChart"></canvas></div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white fw-bold">
                        <i class="bi bi-pie-chart me-1"></i> Đơn hàng theo trạng thái
                    </div>
                    <div class="card-body">
                        @if(count($statusChartData) === 0)
                            <div class="text-center text-muted py-5">Chưa có đơn hàng.</div>
                        @else
                            <div class="chart-box"><canvas id="statusChart"></canvas></div>
                        @endif
                    </div>
                </div>
            </div>

        </div>


        {{-- ================= BẢNG ================= --}}
        <div class="row g-3 mb-4">

            {{-- Top sản phẩm --}}
            <div class="col-lg-7">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white fw-bold">
                        <i class="bi bi-trophy me-1"></i> Top 5 sản phẩm bán chạy
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Sản phẩm</th>
                                        <th class="text-end">Số lượng</th>
                                        <th class="text-end">Doanh thu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topProducts as $i => $p)
                                        <tr>
                                            <td class="fw-bold">{{ $i + 1 }}</td>
                                            <td>{{ $p->product_name }}</td>
                                            <td class="text-end">{{ $p->qty }}</td>
                                            <td class="text-end fw-semibold">{{ $money($p->amount) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                Chưa có dữ liệu trong khoảng này.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Chi tiết theo ngày --}}
            <div class="col-lg-5">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-dark text-white fw-bold">
                        <i class="bi bi-calendar3 me-1"></i> Chi tiết theo ngày
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light" style="position: sticky; top: 0;">
                                    <tr>
                                        <th>Ngày</th>
                                        <th class="text-end">Số đơn</th>
                                        <th class="text-end">Doanh thu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($daily as $row)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($row->day)->format('d/m/Y') }}</td>
                                            <td class="text-end">{{ $row->orders }}</td>
                                            <td class="text-end fw-semibold">{{ $money($row->revenue) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">Không có dữ liệu.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if($daily->isNotEmpty())
                                    <tfoot class="table-light fw-bold">
                                        <tr>
                                            <td>Tổng</td>
                                            <td class="text-end">{{ $completedCount }}</td>
                                            <td class="text-end">{{ $money($revenue) }}</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>


        {{-- ================= THEO DANH MỤC (tùy chọn) =================
             Chỉ hiển thị khi controller truyền biến $byCategory --}}
        @isset($byCategory)
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white fw-bold">
                    <i class="bi bi-tags me-1"></i> Doanh thu theo danh mục
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Danh mục</th>
                                <th class="text-end">Doanh thu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byCategory as $c)
                                <tr>
                                    <td>{{ $c->category }}</td>
                                    <td class="text-end fw-semibold">{{ $money($c->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-4">Không có dữ liệu.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset

    </div>
</div>

{{-- ================= SCRIPT ================= --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    const fmtVND = (v) => new Intl.NumberFormat('vi-VN').format(v) + 'đ';

    const revenueEl = document.getElementById('revenueChart');
    if (revenueEl) {
        const days = @json($daily->pluck('day')->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d/m')));
        new Chart(revenueEl, {
            type: 'line',
            data: {
                labels: days,
                datasets: [{
                    label: 'Doanh thu',
                    data: @json($daily->pluck('revenue')->map(fn ($v) => (float) $v)),
                    borderColor: '#6b1110',
                    backgroundColor: 'rgba(107, 17, 16, 0.12)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => ' ' + fmtVND(ctx.parsed.y) } }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: (v) => fmtVND(v) } }
                }
            }
        });
    }

    const statusEl = document.getElementById('statusChart');
    if (statusEl) {
        new Chart(statusEl, {
            type: 'doughnut',
            data: {
                labels: @json($statusChartLabels),
                datasets: [{
                    data: @json($statusChartData),
                    backgroundColor: @json($statusChartColors)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
</script>
</body>
</html>
