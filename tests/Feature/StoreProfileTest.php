<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\Setting;
use App\Models\TransOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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
