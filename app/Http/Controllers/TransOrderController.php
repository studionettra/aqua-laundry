<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\TransOrder;
use App\Models\TransOrderDetail;
use App\Models\TypeOfService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RealRashid\SweetAlert\Facades\Alert;

class TransOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $search = $request->string('search')->trim()->toString();

            $orders = TransOrder::with(['customer', 'pickup'])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery->where('order_code', 'like', "%{$search}%")
                            ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                                $customerQuery->where('customer_name', 'like', "%{$search}%");
                            });
                    });
                })
                ->orderBy('id', 'desc')
                ->paginate(20)
                ->withQueryString();

            $title = 'Pesanan Laundry';
            confirmDelete('Hapus Pesanan', 'Apakah Anda yakin ingin menghapus pesanan ini?');

            return view('transaction.index', compact('orders', 'title', 'search'));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data pesanan: '.$e->getMessage());
            Alert::toast('Gagal memuat data pesanan.', 'error');

            return redirect()->route('dashboard');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        try {
            $title = 'Buat Pesanan Laundry Baru';
            $customers = Customer::orderBy('customer_name', 'asc')->get();
            $services = TypeOfService::where('service_name', '!=', 'Pajak PPN')
                ->orderBy('service_name', 'asc')
                ->get();
            $tax_percentage = (int) (Setting::where('key', 'tax_percentage')->value('value') ?? 0);
            $tax_is_active = (int) (Setting::where('key', 'tax_is_active')->value('value') ?? 0);

            return view('transaction.create', compact('title', 'customers', 'services', 'tax_percentage', 'tax_is_active'));
        } catch (\Throwable $e) {
            Log::error('Gagal membuka form buat pesanan: '.$e->getMessage());
            Alert::toast('Gagal membuka form buat pesanan.', 'error');

            return redirect()->to('transaction');
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $serviceCount = is_array($request->input('service_id')) ? count($request->input('service_id')) : 0;

        $request->validate([
            'id_customer' => ['required', Rule::exists('customer', 'id')->whereNull('deleted_at')],
            'order_date' => 'required|date',
            'order_end_date' => 'nullable|date|after_or_equal:order_date',
            'service_id' => 'required|array|min:1',
            'service_id.*' => ['required', Rule::exists('type_of_service', 'id')->whereNull('deleted_at')],
            'qty' => ['required', 'array', 'min:1', 'size:'.$serviceCount],
            'qty.*' => 'required|numeric|min:0.1|max:10000',
            'notes' => 'nullable|array',
            'notes.*' => 'nullable|string|max:500',
            'order_pay' => 'nullable|integer|min:0|max:999999999',
            'payment_method' => 'required_with:order_pay|nullable|string|in:Cash,Transfer,QRIS',
        ], [
            'qty.size' => 'Jumlah item qty harus sesuai dengan jumlah layanan yang dipilih.',
        ]);

        try {
            $serviceIds = array_values($request->input('service_id', []));
            $qtys = array_values($request->input('qty', []));
            $notesList = array_values($request->input('notes', []));

            $servicesById = TypeOfService::whereIn('id', $serviceIds)->get()->keyBy('id');

            $totalLayanan = 0;
            $detailsData = [];

            foreach ($serviceIds as $key => $serviceId) {
                $service = $servicesById->get($serviceId);
                if (! $service) {
                    return back()->withInput()->withErrors(['service_id' => 'Layanan yang dipilih tidak valid atau telah dihapus.']);
                }

                $qty = (float) $qtys[$key];
                $subtotal = round(($service->price * $qty) / 100) * 100;

                $detailsData[] = [
                    'id_service' => $serviceId,
                    'qty' => $qty,
                    'subtotal' => $subtotal,
                    'notes' => $notesList[$key] ?? null,
                ];

                $totalLayanan += $subtotal;
            }

            $tax_percentage = (int) (Setting::where('key', 'tax_percentage')->value('value') ?? 0);
            $tax_is_active = (int) (Setting::where('key', 'tax_is_active')->value('value') ?? 0);

            if (! $tax_is_active) {
                $tax_percentage = 0;
            }

            $tax_amount = (int) round(($totalLayanan * $tax_percentage) / 100);
            $finalTotalRaw = $totalLayanan + $tax_amount;
            $finalTotal = (int) (round($finalTotalRaw / 100) * 100);

            $order_pay = null;
            $order_change = null;

            if (filled($request->order_pay)) {
                $order_pay = (int) $request->order_pay;
                if ($order_pay < $finalTotal) {
                    return back()->withInput()->withErrors([
                        'order_pay' => 'Jumlah bayar tidak boleh kurang dari total tagihan (Rp '.number_format($finalTotal, 0, ',', '.').').',
                    ]);
                }
                $order_change = $order_pay - $finalTotal;
            }

            $datePrefix = Carbon::parse($request->order_date)->format('Ymd');
            $attempts = 0;
            $maxAttempts = 3;

            while (true) {
                $attempts++;
                DB::beginTransaction();
                try {
                    $existingCodes = TransOrder::withTrashed()
                        ->where('order_code', 'like', 'LAUNDRY-'.$datePrefix.'-%')
                        ->lockForUpdate()
                        ->pluck('order_code');

                    $maxNumber = $existingCodes->map(fn (string $code): int => (int) substr($code, -4))->max() ?? 0;
                    $newNumber = str_pad((string) ($maxNumber + 1), 4, '0', STR_PAD_LEFT);
                    $orderCode = 'LAUNDRY-'.$datePrefix.'-'.$newNumber;

                    $order = TransOrder::create([
                        'id_customer' => $request->id_customer,
                        'order_code' => $orderCode,
                        'order_date' => $request->order_date,
                        'order_end_date' => $request->order_end_date,
                        'order_status' => 0,
                        'order_pay' => $order_pay,
                        'order_change' => $order_change,
                        'payment_method' => filled($request->order_pay) ? $request->payment_method : null,
                        'tax_percentage' => $tax_percentage,
                        'tax_amount' => $tax_amount,
                        'total' => $finalTotal,
                    ]);

                    foreach ($detailsData as $detail) {
                        TransOrderDetail::create([
                            'id_order' => $order->id,
                            'id_service' => $detail['id_service'],
                            'qty' => $detail['qty'],
                            'subtotal' => $detail['subtotal'],
                            'notes' => $detail['notes'],
                        ]);
                    }

                    DB::commit();
                    break;
                } catch (QueryException $qe) {
                    DB::rollBack();
                    $isDuplicate = in_array((string) $qe->getCode(), ['23000', '23505'], true);
                    if ($isDuplicate && $attempts < $maxAttempts) {
                        continue;
                    }
                    throw $qe;
                }
            }

            Alert::toast('Pesanan berhasil dibuat.', 'success');

            return redirect()->to('transaction');
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Gagal menyimpan pesanan: '.$e->getMessage());
            Alert::toast('Terjadi kesalahan saat menyimpan pesanan. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    public function show(string $id)
    {
        try {
            $title = 'Detail Pesanan';
            $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);

            return view('transaction.show', compact('title', 'order'));
        } catch (\Throwable $e) {
            Log::error('Gagal melihat detail pesanan: '.$e->getMessage());
            Alert::toast('Gagal melihat detail pesanan.', 'error');

            return redirect()->to('transaction');
        }
    }

    /**
     * Print the specified resource receipt.
     */
    public function print(string $id)
    {
        try {
            $title = 'Cetak Nota Order';
            $order = TransOrder::with(['customer', 'details.service'])->findOrFail($id);
            $storeProfile = Setting::storeProfile();

            return view('transaction.print', compact('title', 'order', 'storeProfile'));
        } catch (\Throwable $e) {
            Log::error('Gagal mencetak nota pesanan: '.$e->getMessage());
            Alert::toast('Gagal mencetak nota pesanan.', 'error');

            return redirect()->to('transaction');
        }
    }

    /**
     * Update the production status of an order.
     */
    public function updateStatus(Request $request, string $id)
    {
        $request->validate([
            'order_status' => 'required|integer|between:0,3',
        ]);

        try {
            $order = TransOrder::findOrFail($id);
            if ($order->order_status == 4) {
                Alert::toast('Pesanan yang sudah diambil tidak dapat diubah statusnya.', 'warning');

                return redirect()->back();
            }

            $order->order_status = $request->order_status;
            $order->save();

            Alert::toast('Status pesanan berhasil diperbarui.', 'success');

            return redirect()->back();
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui status pesanan: '.$e->getMessage());
            Alert::toast('Gagal memperbarui status pesanan.', 'error');

            return redirect()->back();
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // Dalam konteks laundry, order yang sudah berjalan biasanya tidak diedit secara master-detail
        // Kecuali hanya untuk update status. (Untuk update status nantinya ada di fitur Pickup)
        // Jadi kita bisa nonaktifkan fungsi edit order atau membatasi perbaikannya.
        Alert::toast('Fitur edit dinonaktifkan untuk pesanan aktif.', 'warning');

        return redirect()->to('transaction');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        Alert::toast('Fitur edit dinonaktifkan untuk pesanan aktif.', 'warning');

        return redirect()->to('transaction');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $order = TransOrder::find($id);
            if ($order) {
                $order->delete();
                Alert::toast('Pesanan berhasil dihapus.', 'success');
            }

            return redirect()->to('transaction');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus pesanan: '.$e->getMessage());
            Alert::toast('Gagal menghapus pesanan. Silakan coba lagi.', 'error');

            return redirect()->to('transaction');
        }
    }
}
