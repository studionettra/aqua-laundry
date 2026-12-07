<?php

namespace App\Http\Controllers;

use App\Models\Level;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RealRashid\SweetAlert\Facades\Alert;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $users = User::with('level')->orderBy('id', 'asc')->get();
            $title = 'Data Pengguna';
            $text = 'Apakah Anda yakin ingin menghapus pengguna ini?';
            confirmDelete('Hapus Pengguna', $text);

            return view('user.index', compact('users', 'title', 'text'));
        } catch (\Throwable $e) {
            Log::error('Gagal memuat data pengguna: '.$e->getMessage());
            Alert::toast('Gagal memuat data pengguna.', 'error');

            return redirect()->route('dashboard');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        try {
            $title = 'Buat Pengguna Baru';
            $levels = Level::orderBy('id', 'asc')->get();

            return view('user.create', compact('title', 'levels'));
        } catch (\Throwable $e) {
            Log::error('Gagal membuka form tambah pengguna: '.$e->getMessage());
            Alert::toast('Gagal membuka form tambah pengguna.', 'error');

            return redirect()->to('user');
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validate = $request->validate([
            'id_level' => ['required', Rule::exists('level', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:50',
            'email' => 'required|email|max:50|unique:user,email',
            'password' => 'required|string|min:6|max:100',
        ]);

        DB::beginTransaction();
        try {
            $validate['password'] = Hash::make($validate['password']);

            User::create($validate);
            DB::commit();

            Alert::toast('Pengguna berhasil ditambahkan.', 'success');

            return redirect()->to('user');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal menambah pengguna: '.$e->getMessage());
            Alert::toast('Gagal menambahkan pengguna. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): RedirectResponse
    {
        return redirect()->route('user.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $edit = User::findOrFail($id);
            if ($edit->id === 1 && auth()->id() !== 1) {
                Alert::toast('Anda tidak memiliki akses untuk mengedit Administrator Utama!', 'error');

                return redirect()->route('user.index');
            }
            $title = 'Edit Pengguna';
            $levels = Level::orderBy('id', 'asc')->get();

            return view('user.edit', compact('title', 'edit', 'levels'));
        } catch (\Throwable $e) {
            Log::error('Gagal membuka form edit pengguna: '.$e->getMessage());
            Alert::toast('Gagal membuka form edit pengguna.', 'error');

            return redirect()->to('user');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === 1 && auth()->id() !== 1) {
            Alert::toast('Anda tidak memiliki akses untuk memperbarui Administrator Utama!', 'error');

            return redirect()->route('user.index');
        }

        $validate = $request->validate([
            'id_level' => ['sometimes', 'required', Rule::exists('level', 'id')->whereNull('deleted_at')],
            'name' => 'required|string|max:50',
            'email' => 'required|email|max:50|unique:user,email,'.$user->id,
            'password' => 'nullable|string|min:6|max:100',
        ]);

        if ($user->id === auth()->id() && isset($validate['id_level']) && (int) $validate['id_level'] !== (int) $user->id_level) {
            return back()->withInput()->withErrors([
                'id_level' => 'Anda tidak dapat mengubah level akun Anda sendiri.',
            ]);
        }

        DB::beginTransaction();
        try {
            $data = [
                'name' => $validate['name'],
                'email' => $validate['email'],
            ];
            if (filled($validate['password'] ?? null)) {
                $data['password'] = Hash::make($validate['password']);
            }
            if (array_key_exists('id_level', $validate)) {
                $data['id_level'] = $validate['id_level'];
            }

            $user->update($data);
            DB::commit();

            Alert::toast('Pengguna berhasil diperbarui.', 'success');

            return redirect()->to('user');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui pengguna: '.$e->getMessage());
            Alert::toast('Gagal memperbarui pengguna. Silakan coba lagi.', 'error');

            return back()->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): RedirectResponse
    {
        try {
            $user = User::with('level')->findOrFail($id);
            if ($user->id === 1) {
                Alert::toast('Akun Administrator Utama (ID 1) tidak dapat dihapus oleh siapa pun!', 'error');

                return redirect()->route('user.index');
            }
            if ($user->id === auth()->id()) {
                Alert::toast('Tidak bisa menghapus diri sendiri!', 'error');

                return redirect()->route('user.index');
            }
            if (strtolower($user->level?->level_name ?? '') === 'administrator') {
                $adminCount = User::whereHas('level', fn ($q) => $q->whereRaw('LOWER(level_name) = ?', ['administrator']))->count();
                if ($adminCount <= 1) {
                    Alert::toast('Tidak dapat menghapus satu-satunya Administrator yang tersisa!', 'error');

                    return redirect()->route('user.index');
                }
            }

            $user->delete();
            Alert::toast('Pengguna berhasil dihapus.', 'success');

            return redirect()->to('user');
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus pengguna: '.$e->getMessage());
            Alert::toast('Gagal menghapus pengguna. Silakan coba lagi.', 'error');

            return redirect()->to('user');
        }
    }
}
