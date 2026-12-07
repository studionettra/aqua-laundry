<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RealRashid\SweetAlert\Facades\Alert;

class StoreProfileController extends Controller
{
    public const LOGO_UPLOAD_DIR = 'uploads/store';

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
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['required', 'string', 'max:500'],
            'store_phone' => ['required', 'string', 'max:30'],
            'store_city' => ['required', 'string', 'max:100'],
            'store_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'reset_logo' => ['nullable', 'boolean'],
        ]);

        $newLogoPath = null;
        $oldLogoPath = Setting::where('key', 'store_logo')->value('value');
        $shouldRemoveOldLogo = false;

        try {
            if ($request->hasFile('store_logo')) {
                $file = $request->file('store_logo');
                $destinationDir = public_path(self::LOGO_UPLOAD_DIR);
                File::ensureDirectoryExists($destinationDir);

                $extension = $file->extension() ?: 'png';
                $filename = 'logo-'.Str::uuid().'.'.$extension;
                $file->move($destinationDir, $filename);

                $newLogoPath = self::LOGO_UPLOAD_DIR.'/'.$filename;
                $shouldRemoveOldLogo = true;
            } elseif ($request->boolean('reset_logo')) {
                $shouldRemoveOldLogo = true;
            }

            $textFields = [
                'store_name' => $validated['store_name'],
                'store_address' => $validated['store_address'],
                'store_phone' => $validated['store_phone'],
                'store_city' => $validated['store_city'],
            ];

            DB::transaction(function () use ($textFields, $newLogoPath, $request): void {
                foreach ($textFields as $key => $value) {
                    Setting::updateOrCreate(['key' => $key], ['value' => trim($value)]);
                }

                if ($newLogoPath !== null) {
                    Setting::updateOrCreate(['key' => 'store_logo'], ['value' => $newLogoPath]);
                } elseif ($request->boolean('reset_logo')) {
                    Setting::updateOrCreate(['key' => 'store_logo'], ['value' => null]);
                }
            });

            if ($shouldRemoveOldLogo) {
                $this->deleteManagedLogo($oldLogoPath);
            }

            Alert::toast('Profil toko berhasil diperbarui.', 'success');

            return redirect()->route('store-profile.index');
        } catch (\Throwable $e) {
            if ($newLogoPath !== null) {
                $this->deleteManagedLogo($newLogoPath);
            }

            Log::error('Gagal memperbarui profil toko: '.$e->getMessage());
            Alert::toast('Gagal memperbarui profil toko. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    private function deleteManagedLogo(?string $logoPath): void
    {
        if (blank($logoPath)) {
            return;
        }

        $normalized = ltrim($logoPath, '/');
        if (! str_starts_with($normalized, self::LOGO_UPLOAD_DIR.'/')) {
            return;
        }

        $fullPath = public_path($normalized);
        if (is_file($fullPath)) {
            File::delete($fullPath);
        }
    }
}
