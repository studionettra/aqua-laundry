<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Setting;
use App\Models\TransOrder;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class ReportController extends Controller
{
    /**
     * Display the report filter and results.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $title = 'Laporan Pendapatan Laundry';

        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'payment_method' => 'nullable|string|in:Cash,Transfer,QRIS',
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        if ($validator->fails()) {
            Alert::toast($validator->errors()->first(), 'error');

            return redirect()->route('report.index');
        }

        try {
            $data = $this->buildReportData($validator->validated(), paginateForWeb: true);

            return view('report.index', array_merge(['title' => $title], $data));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data laporan: '.$e->getMessage());
            Alert::toast('Gagal memuat data laporan.', 'error');

            return redirect()->route('dashboard');
        }
    }

    /**
     * Display a clean print view for the report.
     */
    public function print(Request $request): View|RedirectResponse
    {
        $title = 'Cetak Laporan Pendapatan';

        $validator = Validator::make($request->all(), [
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'payment_method' => 'nullable|string|in:Cash,Transfer,QRIS',
        ]);

        if ($validator->fails()) {
            Alert::toast($validator->errors()->first(), 'error');

            return redirect()->route('report.index');
        }

        try {
            $data = $this->buildReportData($validator->validated(), paginateForWeb: false);

            return view('report.print', array_merge(['title' => $title], $data));
        } catch (\Throwable $e) {
            Log::error('Gagal mencetak laporan: '.$e->getMessage());
            Alert::toast('Gagal mencetak laporan.', 'error');

            return redirect()->route('report.index');
        }
    }

    /**
     * Build shared financial and operational report metrics.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function buildReportData(array $filters, bool $paginateForWeb = false): array
    {
        $startDate = $filters['start_date'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $filters['end_date'] ?? Carbon::now()->format('Y-m-d');
        $paymentMethod = $filters['payment_method'] ?? null;
        $isFilteredByPaymentMethod = filled($paymentMethod);

        $baseQuery = TransOrder::query()
            ->whereBetween('order_date', [$startDate, $endDate]);

        if ($isFilteredByPaymentMethod) {
            $baseQuery->where('payment_method', $paymentMethod);
        }

        if ($paginateForWeb) {
            $metricOrders = (clone $baseQuery)
                ->select(['id', 'id_customer', 'order_date', 'order_status', 'order_pay', 'payment_method', 'tax_amount', 'total'])
                ->get();

            $orders = (clone $baseQuery)
                ->with(['customer'])
                ->orderBy('id', 'desc')
                ->paginate(20)
                ->withQueryString();
        } else {
            $metricOrders = (clone $baseQuery)
                ->with(['customer', 'details.service'])
                ->orderBy('id', 'desc')
                ->get();

            $orders = $metricOrders;
        }

        $paidOrders = $metricOrders->whereNotNull('order_pay');
        $totalRevenue = $paidOrders->sum('total');
        $totalTax = $paidOrders->sum('tax_amount');
        $netIncome = $totalRevenue - $totalTax;

        $totalExpense = $isFilteredByPaymentMethod
            ? 0
            : Expense::whereBetween('expense_date', [$startDate, $endDate])->sum('amount');
        $labaBersih = $isFilteredByPaymentMethod ? null : ($netIncome - $totalExpense);

        $totalCash = $paidOrders->where('payment_method', 'Cash')->sum('total');
        $totalTransfer = $paidOrders->where('payment_method', 'Transfer')->sum('total');
        $totalQRIS = $paidOrders->where('payment_method', 'QRIS')->sum('total');

        $unpaidRevenue = $metricOrders->whereNull('order_pay')->sum('total');
        $totalOrders = $metricOrders->count();
        $paidOrdersCount = $paidOrders->count();
        $averageTransactionValue = $paidOrdersCount > 0 ? $totalRevenue / $paidOrdersCount : 0;

        $uniqueCustomersCount = $metricOrders->pluck('id_customer')->unique()->filter()->count();

        $customerIds = $metricOrders->pluck('id_customer')->unique()->filter();
        $returningCustomersCount = 0;
        if ($customerIds->isNotEmpty()) {
            $orderedBefore = TransOrder::whereIn('id_customer', $customerIds)
                ->where('order_date', '<', $startDate)
                ->pluck('id_customer')
                ->unique();

            $customerOrderCounts = $metricOrders->groupBy('id_customer')->map->count();
            $orderedMultipleInPeriod = $customerOrderCounts->filter(fn (int $count): bool => $count > 1)->keys();

            $returningCustomersCount = $orderedBefore->merge($orderedMultipleInPeriod)->unique()->count();
        }

        $pickedUpCount = $metricOrders->where('order_status', 4)->count();
        $newCount = $metricOrders->where('order_status', '!=', 4)->count();
        $storeProfile = Setting::storeProfile();

        return compact(
            'orders',
            'startDate',
            'endDate',
            'paymentMethod',
            'isFilteredByPaymentMethod',
            'totalRevenue',
            'totalTax',
            'netIncome',
            'totalExpense',
            'labaBersih',
            'unpaidRevenue',
            'totalCash',
            'totalTransfer',
            'totalQRIS',
            'totalOrders',
            'averageTransactionValue',
            'uniqueCustomersCount',
            'returningCustomersCount',
            'pickedUpCount',
            'newCount',
            'storeProfile'
        );
    }
}
