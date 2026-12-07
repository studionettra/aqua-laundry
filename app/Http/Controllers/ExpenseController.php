<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RealRashid\SweetAlert\Facades\Alert;

class ExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $title = 'Data Pengeluaran';
        $search = $request->string('search')->trim()->toString();

        $expenses = Expense::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('category', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('expense_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        confirmDelete('Hapus Pengeluaran', 'Apakah Anda yakin ingin menghapus data pengeluaran ini?');

        return view('expense.index', compact('title', 'expenses', 'search'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $title = 'Tambah Pengeluaran';

        return view('expense.create', compact('title'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0|max:999999999',
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        try {
            Expense::create($validated);
            Alert::toast('Data pengeluaran berhasil ditambahkan.', 'success');

            return redirect()->route('expense.index');
        } catch (\Throwable $e) {
            Log::error('Gagal tambah pengeluaran: '.$e->getMessage());
            Alert::toast('Gagal menambahkan data pengeluaran.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): RedirectResponse
    {
        return redirect()->route('expense.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $title = 'Edit Pengeluaran';
        $expense = Expense::findOrFail($id);

        return view('expense.edit', compact('title', 'expense'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0|max:999999999',
            'category' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        try {
            $expense = Expense::findOrFail($id);
            $expense->update($validated);
            Alert::toast('Data pengeluaran berhasil diperbarui.', 'success');

            return redirect()->route('expense.index');
        } catch (\Throwable $e) {
            Log::error('Gagal update pengeluaran: '.$e->getMessage());
            Alert::toast('Gagal memperbarui data pengeluaran.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $expense = Expense::findOrFail($id);
            $expense->delete();
            Alert::toast('Data pengeluaran berhasil dihapus.', 'success');

            return redirect()->route('expense.index');
        } catch (\Throwable $e) {
            Log::error('Gagal hapus pengeluaran: '.$e->getMessage());
            Alert::toast('Gagal menghapus data pengeluaran.', 'error');

            return back();
        }
    }
}
