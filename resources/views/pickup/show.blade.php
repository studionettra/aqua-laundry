@extends('layouts.app')
@section('title', 'Detail Pengambilan Laundry')

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5>Informasi Pelanggan</h5>
                    <table class="table table-borderless table-sm">
                        <tr>
                            <td width="150">Nama</td>
                            <td>: {{ $pickup->customer->customer_name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>No. Telepon</td>
                            <td>: {{ $pickup->customer->phone ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Alamat</td>
                            <td>: {{ $pickup->customer->address ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5>Informasi Pengambilan</h5>
                    <table class="table table-borderless table-sm">
                        <tr>
                            <td width="150">Nomor Nota</td>
                            <td>: {{ $pickup->order->order_code ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal Diambil</td>
                            <td>: {{ \Carbon\Carbon::parse($pickup->pickup_date)->format('d-m-Y') }}</td>
                        </tr>
                        <tr>
                            <td>Catatan</td>
                            <td>: {{ $pickup->notes ?: '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @if ($pickup->order)
                <h5>Rincian Layanan</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Layanan</th>
                                <th>Harga</th>
                                <th>Qty / Berat</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pickup->order->details as $index => $detail)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $detail->service->service_name ?? 'Layanan dihapus' }}</td>
                                    <td>Rp {{ number_format($detail->service?->price ?? ($detail->qty > 0 ? $detail->subtotal / $detail->qty : 0), 0, ',', '.') }}</td>
                                    <td>{{ $detail->qty }}</td>
                                    <td>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Grand Total</th>
                                <th>Rp {{ number_format($pickup->order->total ?? 0, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif

            <div class="mt-4">
                <a href="{{ route('pickup.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </div>
@endsection
