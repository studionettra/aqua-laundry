<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\Setting;
use App\Models\TransOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

afterEach(function () {
    $logoPath = Setting::where('key', 'store_logo')->value('value');
    if (filled($logoPath)) {
        $fullPath = public_path(ltrim((string) $logoPath, '/'));
        if (is_file($fullPath)) {
            File::delete($fullPath);
        }
    }
    Setting::clearStoreProfileCache();
});

function createStoreProfileActor(string $roleName, string $email): User
{
    $level = Level::firstOrCreate(['level_name' => $roleName]);

    return User::create([
        'id_level' => $level->id,
        'name' => $roleName.' User',
        'email' => $email,
        'password' => bcrypt('password123'),
    ]);
}

test('only administrator can access and update store profile', function () {
    $operator = createStoreProfileActor('Operator', 'op-store@test.com');
    $pimpinan = createStoreProfileActor('Pimpinan', 'pimpinan-store@test.com');
    $admin = createStoreProfileActor('Administrator', 'admin-store@test.com');

    $this->get('/store-profile')->assertRedirect('/');

    $this->actingAs($operator)->get('/store-profile')->assertForbidden();
    $this->actingAs($pimpinan)->get('/store-profile')->assertForbidden();
    $this->actingAs($operator)->put('/store-profile', [])->assertForbidden();

    $this->actingAs($admin)->get('/dashboard')->assertSee('Profil Toko');
    $this->actingAs($operator)->get('/dashboard')->assertDontSee('Profil Toko');
});

test('store profile falls back to defaults when settings keys are missing and updates cleanly', function () {
    $admin = createStoreProfileActor('Administrator', 'admin-store2@test.com');

    $this->actingAs($admin)->get('/store-profile')
        ->assertSuccessful()
        ->assertSee('Aqua Laundry')
        ->assertSee('0812-1817-8150')
        ->assertSee('Jakarta');

    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => '',
        'store_address' => '',
        'store_phone' => '',
        'store_city' => '',
    ])->assertSessionHasErrors(['store_name', 'store_address', 'store_phone', 'store_city']);

    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'Aqua Express Bandung',
        'store_address' => 'Jl. Braga No. 99, Bandung',
        'store_phone' => '0811-2233-4455',
        'store_city' => 'Bandung',
    ])->assertRedirect('/store-profile');

    expect(Setting::where('key', 'store_name')->value('value'))->toBe('Aqua Express Bandung')
        ->and(Setting::where('key', 'store_address')->value('value'))->toBe('Jl. Braga No. 99, Bandung')
        ->and(Setting::where('key', 'store_phone')->value('value'))->toBe('0811-2233-4455')
        ->and(Setting::where('key', 'store_city')->value('value'))->toBe('Bandung');
});

test('transaction receipt and report print views display updated store profile', function () {
    $admin = createStoreProfileActor('Administrator', 'admin-store-print@test.com');

    Setting::updateOrCreate(['key' => 'store_name'], ['value' => 'Aqua Bersih Jaya']);
    Setting::updateOrCreate(['key' => 'store_address'], ['value' => 'Jl. Sudirman No. 10, Surabaya']);
    Setting::updateOrCreate(['key' => 'store_phone'], ['value' => '0822-9988-7766']);
    Setting::updateOrCreate(['key' => 'store_city'], ['value' => 'Surabaya']);

    $customer = Customer::create([
        'customer_name' => 'Andi',
        'phone' => '081234567899',
        'address' => 'Jl. Pahlawan',
    ]);

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'LAUNDRY-STORE-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'total' => 25000,
    ]);

    $this->actingAs($admin)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('NOTA AQUA BERSIH JAYA')
        ->assertSee('Jl. Sudirman No. 10, Surabaya')
        ->assertSee('Telp: 0822-9988-7766');

    $this->actingAs($admin)->get('/report/print')
        ->assertSuccessful()
        ->assertSee('AQUA BERSIH JAYA')
        ->assertSee('Jl. Sudirman No. 10, Surabaya')
        ->assertSee('Telp: 0822-9988-7766')
        ->assertSee('Surabaya,');
});

test('administrator can upload store logo, apply it across the website, replace it, and reset to default', function () {
    $admin = createStoreProfileActor('Administrator', 'admin-logo@test.com');

    $firstLogo = UploadedFile::fake()->image('brand-one.png', 320, 120);

    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'KlinWash Nusantara',
        'store_address' => 'Jl. Merdeka No. 1, Jakarta',
        'store_phone' => '0812-0000-1111',
        'store_city' => 'Jakarta',
        'store_logo' => $firstLogo,
    ])->assertRedirect('/store-profile');

    $firstLogoPath = Setting::where('key', 'store_logo')->value('value');
    expect($firstLogoPath)->toStartWith('uploads/store/logo-')
        ->and(is_file(public_path($firstLogoPath)))->toBeTrue();

    $customer = Customer::create([
        'customer_name' => 'Budi',
        'phone' => '081234567890',
        'address' => 'Jl. Kebon Jeruk',
    ]);

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'LAUNDRY-LOGO-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'total' => 15000,
    ]);

    // Halaman dashboard, sidebar, title, footer & favicon memakai nama + logo baru
    $this->actingAs($admin)->get('/dashboard')
        ->assertSuccessful()
        ->assertSee('KlinWash Nusantara')
        ->assertSee($firstLogoPath)
        ->assertDontSee('aquaLaundry_logo.png');

    // Nota transaksi & laporan cetak juga memakai logo & nama baru
    $this->actingAs($admin)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('NOTA KLINWASH NUSANTARA')
        ->assertSee($firstLogoPath);

    $this->actingAs($admin)->get('/report/print')
        ->assertSuccessful()
        ->assertSee('KLINWASH NUSANTARA')
        ->assertSee($firstLogoPath);

    // Halaman login (guest) juga menampilkan nama & logo baru
    auth()->logout();
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('KlinWash Nusantara')
        ->assertSee($firstLogoPath);

    // Ganti logo kedua -> file logo pertama harus terhapus otomatis
    $secondLogo = UploadedFile::fake()->image('brand-two.webp', 300, 300);
    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'KlinWash Nusantara',
        'store_address' => 'Jl. Merdeka No. 1, Jakarta',
        'store_phone' => '0812-0000-1111',
        'store_city' => 'Jakarta',
        'store_logo' => $secondLogo,
    ])->assertRedirect('/store-profile');

    $secondLogoPath = Setting::where('key', 'store_logo')->value('value');
    expect($secondLogoPath)->not->toBe($firstLogoPath)
        ->and(is_file(public_path($firstLogoPath)))->toBeFalse()
        ->and(is_file(public_path($secondLogoPath)))->toBeTrue();

    // Reset ke logo default -> file logo kedua terhapus & kembali ke aquaLaundry_logo.png
    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'KlinWash Nusantara',
        'store_address' => 'Jl. Merdeka No. 1, Jakarta',
        'store_phone' => '0812-0000-1111',
        'store_city' => 'Jakarta',
        'reset_logo' => '1',
    ])->assertRedirect('/store-profile');

    expect(Setting::where('key', 'store_logo')->value('value'))->toBeNull()
        ->and(is_file(public_path($secondLogoPath)))->toBeFalse();

    $this->actingAs($admin)->get('/dashboard')
        ->assertSuccessful()
        ->assertSee('aquaLaundry_logo.png')
        ->assertSee('favicon.svg');
});

test('store logo upload rejects unsupported file types and oversized files', function () {
    $admin = createStoreProfileActor('Administrator', 'admin-logo-invalid@test.com');

    $svgFile = UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml');

    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'Aqua Laundry',
        'store_address' => 'Jl. Test',
        'store_phone' => '0812345678',
        'store_city' => 'Jakarta',
        'store_logo' => $svgFile,
    ])->assertSessionHasErrors('store_logo');

    $oversizedFile = UploadedFile::fake()->image('huge.png')->size(2500);

    $this->actingAs($admin)->put('/store-profile', [
        'store_name' => 'Aqua Laundry',
        'store_address' => 'Jl. Test',
        'store_phone' => '0812345678',
        'store_city' => 'Jakarta',
        'store_logo' => $oversizedFile,
    ])->assertSessionHasErrors('store_logo');
});
