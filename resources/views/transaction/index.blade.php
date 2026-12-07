@extends('layouts.app')
@section('title', 'Order Laundry')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
                <form action="{{ route('transaction.index') }}" method="GET" class="d-flex gap-2" style="max-width: 380px; width: 100%;">
                    <input type="text" name="search" class="form-control" placeholder="Cari kode nota atau nama customer..." value="{{ $search ?? '' }}">
                    <button type="submit" class="btn btn-outline-primary flex-shrink-0" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if (!empty($search))
                        <a href="{{ route('transaction.index') }}" class="btn btn-outline-secondary flex-shrink-0" title="Reset">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </form>
                <a href="{{ route('transaction.create') }}" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-plus-lg me-1"></i> Buat Order
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="5%">No</th>
                            <th class="text-center">Kode Order</th>
                            <th>Customer</th>
                            <th class="text-center">Tanggal</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Tipe Pembayaran</th>
                            <th class="text-center" width="16%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $index => $order)
                            <tr>
                                <td class="text-center">{{ ($orders->firstItem() ?? 1) + $index }}</td>
                                <td class="text-center fw-semibold text-primary">{{ $order->order_code }}</td>
                                <td>{{ $order->customer->customer_name ?? 'Unknown' }}</td>
                                <td class="text-center">{{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    @if ($order->order_status == 0)
                                        <span class="badge bg-secondary">Baru</span>
                                    @elseif ($order->order_status == 1)
                                        <span class="badge bg-warning text-dark">Dicuci</span>
                                    @elseif ($order->order_status == 2)
                                        <span class="badge bg-info text-dark">Disetrika</span>
                                    @elseif ($order->order_status == 3)
                                        <span class="badge bg-primary">Siap Diambil</span>
                                    @elseif ($order->order_status == 4)
                                        <span class="badge bg-success">Sudah Diambil</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if ($order->payment_method)
                                        <span class="badge bg-info text-dark">{{ $order->payment_method }}</span>
                                    @else
                                        @if ($order->order_status == 4 && $order->pickup && str_contains($order->pickup->notes ?? '', '(Lunas dibayar saat Pickup)'))
                                            <span class="badge bg-secondary" title="Lunas saat Pickup">Bayar Di Akhir</span>
                                        @elseif (!is_null($order->order_pay))
                                            <span class="badge bg-info text-dark">Bayar Di Awal</span>
                                        @else
                                            <span class="badge bg-secondary">Bayar Di Akhir</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        <a href="{{ route('transaction.show', $order->id) }}" class="btn btn-info text-white btn-action-icon"
                                            title="Lihat Detail">
                                            <i class="bi bi-eye-fill"></i>
                                        </a>
                                        <a href="{{ route('transaction.print', $order->id) }}" target="_blank"
                                            class="btn btn-secondary btn-action-icon" title="Cetak Nota">
                                            <i class="bi bi-printer-fill"></i>
                                        </a>
                                        @if($order->customer?->phone)
                                            @php
                                                $phone = preg_replace('/[^0-9]/', '', $order->customer->phone);
                                                if (str_starts_with($phone, '0')) {
                                                    $phone = '62' . substr($phone, 1);
                                                }
                                                $statusText = match ((int) $order->order_status) {
                                                    3 => 'sudah *Siap Diambil*',
                                                    4 => 'telah *Selesai & Diambil*',
                                                    default => 'sedang *Diproses*',
                                                };
                                                $waMessage = "Halo kak *" . ($order->customer->customer_name ?? '') . "*, pesanan laundry dengan nomor nota *" . $order->order_code . "* saat ini " . $statusText . ". Total tagihan: *Rp " . number_format($order->total, 0, ',', '.') . "*. Terima kasih.";
                                            @endphp
                                            <a href="https://wa.me/{{ $phone }}?text={{ urlencode($waMessage) }}" target="_blank" class="btn btn-success btn-action-icon" title="Kirim WA">
                                                <i class="bi bi-whatsapp"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('transaction.destroy', $order->id) }}" class="btn btn-danger btn-action-icon"
                                            data-confirm-delete="true" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-4 d-block mb-2"></i>
                                    Belum ada data pesanan laundry.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $orders->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
