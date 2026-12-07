@extends('layouts.app')
@section('title', 'Laporan Pendapatan Laundry')

@section('content')
    <style>
        .report-section-label {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .report-icon-chip {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .report-icon-chip i::before {
            vertical-align: 0;
        }

        .report-metric-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 3px;
        }

        .report-metric-value {
            font-size: 1.08rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
        }

        .card-profit-highlight {
            background-color: #eff6ff;
            border-color: #93c5fd !important;
        }
    </style>

    <!-- Section Operasional & Pembayaran -->
    <div class="row mb-4 g-4">
        <!-- Operasional -->
        <div class="col-12 col-xl-5">
            <div class="report-section-label"><i class="bi bi-activity"></i> Operasional</div>
            <div class="row row-cols-1 row-cols-sm-2 g-3">
                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="report-icon-chip" style="background-color: #eff6ff; color: #095cde;">
                                <i class="bi bi-bag-fill"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="report-metric-label">Total Order</div>
                                <div class="report-metric-value">{{ $totalOrders }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="report-icon-chip" style="background-color: #ecfdf5; color: #059669;">
                                <i class="bi bi-graph-up"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="report-metric-label">Avg Transaksi</div>
                                <div class="report-metric-value text-truncate"
                                    title="Rp {{ number_format($averageTransactionValue, 0, ',', '.') }}">
                                    Rp {{ number_format($averageTransactionValue, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="col-12 col-xl-7">
            <div class="report-section-label"><i class="bi bi-credit-card"></i> Metode Pembayaran</div>
            <div class="row row-cols-1 row-cols-sm-3 g-3">
                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="report-icon-chip" style="background-color: #f0f9ff; color: #0284c7;">
                                <i class="bi bi-cash"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="report-metric-label">Total Cash</div>
                                <div class="report-metric-value text-truncate">Rp {{ number_format($totalCash ?? 0, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="report-icon-chip" style="background-color: #f1f5f9; color: #334155;">
                                <i class="bi bi-bank"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="report-metric-label">Total Transfer</div>
                                <div class="report-metric-value text-truncate">Rp {{ number_format($totalTransfer ?? 0, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center gap-3">
                            <div class="report-icon-chip" style="background-color: #fffbeb; color: #d97706;">
                                <i class="bi bi-qr-code-scan"></i>
                            </div>
                            <div class="min-width-0">
                                <div class="report-metric-label">Total QRIS</div>
                                <div class="report-metric-value text-truncate">Rp {{ number_format($totalQRIS ?? 0, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section Keuangan -->
    <div class="report-section-label"><i class="bi bi-cash-stack"></i> Rekapitulasi Keuangan (Lunas)</div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-4">
        <div class="col">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #eff6ff; color: #095cde;">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div>
                        <div class="report-metric-label">Total Kotor (Lunas)</div>
                        <div class="report-metric-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #f1f5f9; color: #475569;">
                        <i class="bi bi-percent"></i>
                    </div>
                    <div>
                        <div class="report-metric-label">Total Pajak (Lunas)</div>
                        <div class="report-metric-value">Rp {{ number_format($totalTax, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #ecfdf5; color: #059669;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div>
                        <div class="report-metric-label text-success">Pendapatan Bersih</div>
                        <div class="report-metric-value text-success">Rp {{ number_format($netIncome, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #fef2f2; color: #dc2626;">
                        <i class="bi bi-arrow-down-circle"></i>
                    </div>
                    <div>
                        <div class="report-metric-label text-danger">Total Pengeluaran</div>
                        @if (!empty($isFilteredByPaymentMethod))
                            <div class="report-metric-value text-muted">-</div>
                            <small class="text-muted">Tidak difilter per metode</small>
                        @else
                            <div class="report-metric-value text-danger">Rp {{ number_format($totalExpense, 0, ',', '.') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card h-100 mb-0 card-profit-highlight">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #095cde; color: #ffffff;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <div>
                        <div class="report-metric-label text-primary">Laba Bersih</div>
                        @if (is_null($labaBersih))
                            <div class="report-metric-value text-muted">-</div>
                            <small class="text-muted">Pilih "Semua" untuk laba bersih</small>
                        @else
                            <div class="report-metric-value text-primary">Rp {{ number_format($labaBersih, 0, ',', '.') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div class="report-icon-chip" style="background-color: #fffbeb; color: #d97706;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="report-metric-label">Tagihan Belum Lunas</div>
                        <div class="report-metric-value">Rp {{ number_format($unpaidRevenue, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card Laporan -->
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <!-- Form Filter Berdasarkan Tanggal -->
            <div class="p-3 rounded-3 mb-4 border bg-light">
                <form action="{{ route('report.index') }}" method="GET" class="mb-0">
                    <div class="row align-items-end g-3">
                        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                            <label for="start_date" class="form-label fw-semibold small text-muted mb-1">Tanggal Awal</label>
                            <input type="text" id="start_date" name="start_date" class="form-control js-date-input"
                                value="{{ $startDate }}" data-linked-end="#end_date" placeholder="dd-mm-yyyy" autocomplete="off" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                            <label for="end_date" class="form-label fw-semibold small text-muted mb-1">Tanggal Akhir</label>
                            <input type="text" id="end_date" name="end_date" class="form-control js-date-input"
                                value="{{ $endDate }}" data-min-date="{{ $startDate }}" placeholder="dd-mm-yyyy" autocomplete="off" required>
                        </div>
                        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                            <label for="payment_method" class="form-label fw-semibold small text-muted mb-1">Metode Bayar</label>
                            <select id="payment_method" name="payment_method" class="form-select">
                                <option value="">Semua</option>
                                <option value="Cash" {{ ($paymentMethod ?? '') == 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Transfer" {{ ($paymentMethod ?? '') == 'Transfer' ? 'selected' : '' }}>Transfer</option>
                                <option value="QRIS" {{ ($paymentMethod ?? '') == 'QRIS' ? 'selected' : '' }}>QRIS</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-12 col-lg-6">
                            <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-search me-1"></i> Tampilkan
                                </button>
                                <a href="{{ route('report.print', ['start_date' => $startDate, 'end_date' => $endDate, 'payment_method' => $paymentMethod ?? '']) }}"
                                    target="_blank" class="btn btn-success px-4">
                                    <i class="bi bi-printer me-1"></i> Cetak Laporan
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tabel Hasil Laporan -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light text-center">
                        <tr>
                            <th width="5%">No</th>
                            <th width="12%">Tanggal</th>
                            <th width="15%">Nomor Nota</th>
                            <th>Nama Pelanggan</th>
                            <th width="12%">Status Cucian</th>
                            <th width="15%">Status Pembayaran</th>
                            <th width="15%">Pajak</th>
                            <th width="15%">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $index => $order)
                            <tr>
                                <td class="text-center">{{ ($orders->firstItem() ?? 1) + $index }}</td>
                                <td class="text-center">
                                    {{ \Carbon\Carbon::parse($order->order_date)->format('d-m-Y') }}
                                </td>
                                <td class="text-center fw-semibold">{{ $order->order_code }}</td>
                                <td>{{ $order->customer->customer_name ?? '-' }}</td>
                                <td class="text-center">
                                    @if ($order->order_status == 4)
                                        <span class="badge bg-success px-3 py-1">Diambil</span>
                                    @else
                                        <span class="badge bg-warning text-dark px-3 py-1">Diproses</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if (!is_null($order->order_pay))
                                        <span class="badge bg-primary px-3 py-1">Lunas</span>
                                        @if($order->payment_method)
                                            <div class="mt-1"><small class="text-muted">{{ $order->payment_method }}</small></div>
                                        @endif
                                    @else
                                        <span class="badge bg-danger px-3 py-1">Belum Lunas</span>
                                    @endif
                                </td>
                                <td class="text-end">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi pada rentang tanggal ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($orders->hasPages())
                <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                    <div class="small text-muted">
                        Menampilkan {{ $orders->firstItem() }}–{{ $orders->lastItem() }} dari {{ $orders->total() }} transaksi
                    </div>
                    <div>
                        {{ $orders->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
