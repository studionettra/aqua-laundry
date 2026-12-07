<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RealRashid\SweetAlert\Facades\Alert;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $search = $request->string('search')->trim()->toString();

            $customers = Customer::query()
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($subQuery) use ($search): void {
                        $subQuery->where('customer_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('address', 'like', "%{$search}%");
                    });
                })
                ->orderBy('id', 'desc')
                ->paginate(20)
                ->withQueryString();

            $title = 'Data Pelanggan';
            confirmDelete('Hapus Pelanggan', 'Apakah Anda yakin ingin menghapus pelanggan ini?');

            return view('customer.index', compact('customers', 'title', 'search'));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data pelanggan: '.$e->getMessage());
            Alert::toast('Gagal memuat data pelanggan.', 'error');

            return redirect()->route('dashboard');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        try {
            $title = 'Buat Pelanggan Baru';

            return view('customer.create', compact('title'));
        } catch (\Throwable $e) {
            Log::error('Gagal membuka form tambah pelanggan: '.$e->getMessage());
            Alert::toast('Gagal membuka form tambah pelanggan.', 'error');

            return redirect()->to('customer');
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validate = $request->validate([
            'customer_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'address' => 'required|string|max:1000',
        ], [
            'phone.regex' => 'Nomor telepon harus terdiri dari 8 hingga 20 digit angka.',
        ]);

        try {
            Customer::create($validate);
            Alert::toast('Pelanggan berhasil ditambahkan.', 'success');

            return redirect()->to('customer');
        } catch (\Throwable $e) {
            Log::error('Gagal menambah pelanggan: '.$e->getMessage());
            Alert::toast('Gagal menambahkan pelanggan. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): RedirectResponse
    {
        return redirect()->route('customer.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $title = 'Edit Pelanggan';
            $edit = Customer::findOrFail($id);

            return view('customer.edit', compact('title', 'edit'));
        } catch (\Throwable $e) {
            Log::error('Gagal membuka form edit pelanggan: '.$e->getMessage());
            Alert::toast('Gagal membuka form edit pelanggan.', 'error');

            return redirect()->to('customer');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $validate = $request->validate([
            'customer_name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'regex:/^[0-9]{8,20}$/'],
            'address' => 'required|string|max:1000',
        ], [
            'phone.regex' => 'Nomor telepon harus terdiri dari 8 hingga 20 digit angka.',
        ]);

        try {
            Customer::findOrFail($id)->update($validate);
            Alert::toast('Pelanggan berhasil diperbarui.', 'success');

            return redirect()->to('customer');
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui pelanggan: '.$e->getMessage());
            Alert::toast('Gagal memperbarui pelanggan. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $customer = Customer::find($id);
            if ($customer) {
                $customer->delete();
                Alert::toast('Pelanggan berhasil dihapus.', 'success');
            }

            return redirect()->to('customer');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus pelanggan: '.$e->getMessage());
            Alert::toast('Gagal menghapus pelanggan. Silakan coba lagi.', 'error');

            return redirect()->to('customer');
        }
    }
}
