<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class StoreProfileController extends Controller
{
    public function index(): View|RedirectResponse
    {
        try {
            $title = 'Profil Toko';
            $profile = Setting::storeProfile();

            return view('store-profile.index', compact('title', 'profile'));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat profil toko: '.$e->getMessage());
            Alert::toast('Gagal memuat data profil toko.', 'error');

            return redirect()->route('dashboard');
        }
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => 'required|string|max:100',
            'store_address' => 'required|string|max:500',
            'store_phone' => 'required|string|max:30',
            'store_city' => 'required|string|max:100',
        ]);

        try {
            DB::transaction(function () use ($validated): void {
                foreach ($validated as $key => $value) {
                    Setting::updateOrCreate(['key' => $key], ['value' => trim($value)]);
                }
            });

            Alert::toast('Profil toko berhasil diperbarui.', 'success');

            return redirect()->route('store-profile.index');
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui profil toko: '.$e->getMessage());
            Alert::toast('Gagal memperbarui profil toko. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }
}
