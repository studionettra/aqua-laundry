@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <style>
        .kpi-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .kpi-icon-box i::before {
            vertical-align: 0;
        }

        .kpi-value {
            font-size: 1.12rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }

        .btn-quick-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-weight: 600;
            border-radius: 10px;
            padding: 9px 16px;
        }

        .btn-quick-action i::before {
            vertical-align: 0;
        }
    </style>

    <!-- Bagian Selamat Datang -->
    <div class="row mb-3 mb-md-4">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-body py-3 px-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div class="d-flex align-items-center min-width-0">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold flex-shrink-0"
                                 style="width: 46px; height: 46px; font-size: 1.1rem; background: linear-gradient(135deg, #095CDE 0%, #0EA5E9 100%);">
                                {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="ms-3 lh-sm text-truncate">
                                <h5 class="fw-bold text-dark mb-1 text-truncate" style="font-size: 1.08rem;">
                                    Selamat Datang, {{ auth()->user()->name }}!
                                </h5>
                                <p class="text-muted mb-0 small text-truncate">
                                    {{ auth()->user()->level->level_name ?? 'Staff' }} &middot; Aqua Laundry
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu Ringkasan Statistik Operasional Hari Ini -->
    <div class="row mb-3 mb-md-4 g-3">
        <!-- Kartu 1: Order Masuk Hari Ini -->
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="kpi-icon-box" style="background-color: #eff6ff; color: #095cde;">
                            <i class="bi bi-cart-check-fill"></i>
                        </div>
                        <div class="text-truncate" style="min-width: 0;">
                            <div class="text-muted fw-semibold small mb-1 text-truncate">Order Hari Ini</div>
                            <div class="kpi-value text-truncate">{{ $todayOrders }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 2: Pendapatan Hari Ini -->
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="kpi-icon-box" style="background-color: #ecfdf5; color: #059669;">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div class="text-truncate" style="min-width: 0;">
                            <div class="text-muted fw-semibold small mb-1 text-truncate">Pendapatan Hari Ini</div>
                            <div class="kpi-value text-truncate" title="Rp {{ number_format($todayRevenue, 0, ',', '.') }}">
                                Rp {{ number_format($todayRevenue, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 3: Cucian Belum Diambil -->
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="kpi-icon-box" style="background-color: #f0f9ff; color: #0284c7;">
                            <i class="bi bi-hourglass-split"></i>
                        </div>
                        <div class="text-truncate" style="min-width: 0;">
                            <div class="text-muted fw-semibold small mb-1 text-truncate">Belum Diambil</div>
                            <div class="kpi-value text-truncate">{{ $unclaimedOrders }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 4: Dinamis (Admin/Operator: Tagihan Unpaid, Pimpinan: Total Pelanggan) -->
        <div class="col-6 col-lg-3">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center gap-3">
                        @if (in_array(auth()->user()->level->level_name ?? '', ['Administrator', 'Operator']))
                            <div class="kpi-icon-box" style="background-color: #fffbeb; color: #d97706;">
                                <i class="bi bi-clock-history"></i>
                            </div>
                            <div class="text-truncate" style="min-width: 0;">
                                <div class="text-muted fw-semibold small mb-1 text-truncate">Tagihan Unpaid</div>
                                <div class="kpi-value text-truncate" title="Rp {{ number_format($unpaidBills ?? 0, 0, ',', '.') }}">
                                    Rp {{ number_format($unpaidBills ?? 0, 0, ',', '.') }}
                                </div>
                            </div>
                        @else
                            <div class="kpi-icon-box" style="background-color: #f1f5f9; color: #334155;">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <div class="text-truncate" style="min-width: 0;">
                                <div class="text-muted fw-semibold small mb-1 text-truncate">Total Pelanggan</div>
                                <div class="kpi-value text-truncate">{{ $totalCustomers }}</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Khusus Pimpinan: Ringkasan Bulanan & Grafik -->
    @if (in_array(auth()->user()->level->level_name ?? '', ['Pimpinan']))
        <div class="row mb-4 g-3">
            <div class="col-12 col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <h5 class="fw-bold text-dark mb-4">Ringkasan Bulan Ini</h5>
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="kpi-icon-box" style="background-color: #eff6ff; color: #095cde;">
                                    <i class="bi bi-cash-coin"></i>
                                </div>
                                <div>
                                    <div class="text-muted small fw-semibold mb-1">Pendapatan Bulan Ini</div>
                                    <div class="fw-bold text-dark fs-5">Rp {{ number_format($monthlyRevenue ?? 0, 0, ',', '.') }}</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="kpi-icon-box" style="background-color: #ecfdf5; color: #059669;">
                                    <i class="bi bi-receipt"></i>
                                </div>
                                <div>
                                    <div class="text-muted small fw-semibold mb-1">Order Bulan Ini</div>
                                    <div class="fw-bold text-dark fs-5">{{ $monthlyOrders ?? 0 }}</div>
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('report.index') }}" class="btn btn-primary w-100">
                            <i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Lihat Detail Laporan
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-8">
                <div class="card h-100 mb-0">
                    <div class="card-header bg-transparent border-bottom py-3 px-4">
                        <h5 class="fw-bold text-dark mb-0">Tren Pendapatan (7 Hari Terakhir)</h5>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div id="revenue-chart"></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Aksi Cepat -->
    @if (in_array(auth()->user()->level->level_name ?? '', ['Administrator', 'Operator']))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card mb-0">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="fw-bold text-dark mb-3" style="font-size: 1rem;">Aksi Cepat</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('transaction.create') }}" class="btn btn-primary btn-quick-action">
                                <i class="bi bi-cart-plus-fill"></i>
                                <span>Tambah Order Baru</span>
                            </a>
                            <a href="{{ route('pickup.index') }}" class="btn btn-success btn-quick-action">
                                <i class="bi bi-bag-check-fill"></i>
                                <span>Catat Pengambilan</span>
                            </a>
                            <a href="{{ route('customer.create') }}" class="btn btn-outline-primary btn-quick-action">
                                <i class="bi bi-person-plus-fill"></i>
                                <span>Tambah Pelanggan</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Cucian Aktif Terbaru yang Belum Diambil -->
        <div class="row">
            <div class="col-12">
                <div class="card mb-0">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="fw-bold text-dark mb-3" style="font-size: 1rem;">Antrean Cucian Terbaru (Belum Diambil)</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0 text-nowrap">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" style="width: 5%">No</th>
                                        <th class="text-center" style="width: 15%">Kode Nota</th>
                                        <th style="width: 22%">Nama Pelanggan</th>
                                        <th class="text-center" style="width: 14%">Tanggal Masuk</th>
                                        <th class="text-center" style="width: 16%">Batas Pengambilan</th>
                                        <th class="text-end" style="width: 15%">Total Tagihan</th>
                                        <th class="text-center" style="width: 13%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentActiveOrders as $index => $order)
                                        <tr>
                                            <td class="text-center">{{ $index + 1 }}</td>
                                            <td class="text-center fw-bold text-primary">{{ $order->order_code }}</td>
                                            <td>{{ $order->customer->customer_name ?? '-' }}</td>
                                            <td class="text-center">{{ date('d M Y', strtotime($order->order_date)) }}</td>
                                            <td class="text-center">
                                                @if ($order->order_end_date)
                                                    @if (\Carbon\Carbon::parse($order->order_end_date)->lt(today()))
                                                        <span class="badge bg-danger" title="Sudah melewati batas waktu!">
                                                            {{ date('d M Y', strtotime($order->order_end_date)) }} (Overdue)
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning text-dark">
                                                            {{ date('d M Y', strtotime($order->order_end_date)) }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-end fw-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                            <td class="text-center">
                                                <div class="table-actions">
                                                    <a href="{{ route('transaction.show', $order->id) }}" class="btn btn-info text-white btn-action-icon" title="Detail Order">
                                                        <i class="bi bi-eye-fill"></i>
                                                    </a>
                                                    <a href="{{ route('transaction.print', $order->id) }}" target="_blank" class="btn btn-secondary btn-action-icon" title="Cetak Nota">
                                                        <i class="bi bi-printer-fill"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">
                                                <i class="bi bi-info-circle fs-4 d-block mb-2"></i>
                                                Tidak ada cucian aktif yang belum diambil saat ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if (in_array(auth()->user()->level->level_name ?? '', ['Pimpinan']))
        <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var options = {
                    series: [{
                        name: 'Pendapatan',
                        data: {!! json_encode($chartRevenues ?? []) !!}
                    }],
                    chart: {
                        height: 300,
                        type: 'area',
                        toolbar: { show: false },
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
                    },
                    colors: ['#095CDE'],
                    dataLabels: { enabled: false },
                    stroke: { curve: 'smooth', width: 2 },
                    xaxis: {
                        categories: {!! json_encode($chartDates ?? []) !!},
                    },
                    yaxis: {
                        labels: {
                            formatter: function (value) {
                                return "Rp " + value.toLocaleString("id-ID");
                            }
                        }
                    },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return "Rp " + val.toLocaleString("id-ID");
                            }
                        }
                    }
                };

                var chart = new ApexCharts(document.querySelector("#revenue-chart"), options);
                chart.render();
            });
        </script>
    @endif
@endsection
