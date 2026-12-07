<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Level;
use App\Models\Setting;
use App\Models\TransLaundryPickup;
use App\Models\TransOrder;
use App\Models\TypeOfService;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function makeUserWithRole(string $roleName, string $email): User
{
    $level = Level::firstOrCreate(['level_name' => $roleName]);

    return User::create([
        'id_level' => $level->id,
        'name' => $roleName.' User',
        'email' => $email,
        'password' => bcrypt('password123'),
    ]);
}

test('cache and jobs tables exist and order_code has unique index', function () {
    expect(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('cache_locks'))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeTrue()
        ->and(Schema::hasTable('failed_jobs'))->toBeTrue();

    $customer = Customer::create([
        'customer_name' => 'Pelanggan Unik',
        'phone' => '081234567890',
        'address' => 'Jl. Test',
    ]);

    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'LAUNDRY-UNIQUE-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'total' => 10000,
    ]);

    expect(fn () => TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'LAUNDRY-UNIQUE-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'total' => 10000,
    ]))->toThrow(QueryException::class);
});

test('login route applies rate limiting after repeated failed attempts', function () {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/action-login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect();
    }

    $this->post('/action-login', [
        'email' => 'nobody@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});

test('store order rejects soft-deleted customer or service and mismatched qty array', function () {
    $admin = makeUserWithRole('Administrator', 'admin-val@test.com');

    $customer = Customer::create([
        'customer_name' => 'Deleted Cust',
        'phone' => '081234567891',
        'address' => 'Jl. A',
    ]);
    $customer->delete();

    $activeCustomer = Customer::create([
        'customer_name' => 'Active Cust',
        'phone' => '081234567892',
        'address' => 'Jl. B',
    ]);

    $deletedService = TypeOfService::create([
        'service_name' => 'Deleted Svc',
        'price' => 5000,
    ]);
    $deletedService->delete();

    $activeService = TypeOfService::create([
        'service_name' => 'Active Svc',
        'price' => 5000,
    ]);

    $this->actingAs($admin)->post('/transaction', [
        'id_customer' => $customer->id,
        'order_date' => now()->format('Y-m-d'),
        'service_id' => [$activeService->id],
        'qty' => [1],
    ])->assertSessionHasErrors('id_customer');

    $this->actingAs($admin)->post('/transaction', [
        'id_customer' => $activeCustomer->id,
        'order_date' => now()->format('Y-m-d'),
        'service_id' => [$deletedService->id],
        'qty' => [1],
    ])->assertSessionHasErrors('service_id.0');

    $this->actingAs($admin)->post('/transaction', [
        'id_customer' => $activeCustomer->id,
        'order_date' => now()->format('Y-m-d'),
        'service_id' => [$activeService->id, $activeService->id],
        'qty' => [1],
    ])->assertSessionHasErrors('qty');
});

test('show and print order display exact service price and accurate subtotal with rounding', function () {
    $admin = makeUserWithRole('Administrator', 'admin-print-fix@test.com');
    $customer = Customer::create([
        'customer_name' => 'Budi',
        'phone' => '081234567893',
        'address' => 'Jl. C',
    ]);
    $service = TypeOfService::create([
        'service_name' => 'Cuci Komplit',
        'price' => 5500,
    ]);

    Setting::updateOrCreate(['key' => 'tax_percentage'], ['value' => '10']);
    Setting::updateOrCreate(['key' => 'tax_is_active'], ['value' => '1']);

    $this->actingAs($admin)->post('/transaction', [
        'id_customer' => $customer->id,
        'order_date' => now()->format('Y-m-d'),
        'service_id' => [$service->id],
        'qty' => [1.3],
    ])->assertRedirect('/transaction');

    $order = TransOrder::latest('id')->firstOrFail();

    $this->actingAs($admin)->get("/transaction/{$order->id}")
        ->assertSuccessful()
        ->assertSee('Rp 5.500')
        ->assertDontSee('Rp 5.538');

    $this->actingAs($admin)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('Rp 5.500')
        ->assertSee('Rp 7.200')
        ->assertDontSee('Rp 7.180');
});

test('deleting pickup reverts payment fields only when paid during pickup and keeps zero-total unpaid orders payable', function () {
    $operator = makeUserWithRole('Operator', 'op-pickup-fix@test.com');
    $customer = Customer::create([
        'customer_name' => 'Sari',
        'phone' => '081234567894',
        'address' => 'Jl. D',
    ]);

    $zeroOrder = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-ZERO-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 3,
        'order_pay' => null,
        'total' => 0,
    ]);

    $this->actingAs($operator)->get('/pickup')
        ->assertSuccessful()
        ->assertSee('Bayar & Konfirmasi Ambil');

    $this->actingAs($operator)->post('/pickup', [
        'id_order' => $zeroOrder->id,
        'order_pay' => 0,
        'payment_method' => 'Cash',
    ])->assertRedirect('/pickup');

    $pickup = TransLaundryPickup::where('id_order', $zeroOrder->id)->firstOrFail();

    $this->actingAs($operator)->delete("/pickup/{$pickup->id}")
        ->assertRedirect('/pickup');

    $zeroOrder->refresh();
    expect($zeroOrder->order_status)->toBe(3)
        ->and($zeroOrder->order_pay)->toBeNull()
        ->and($zeroOrder->payment_method)->toBeNull();
});

test('secondary administrator can create users and core system levels cannot be renamed', function () {
    $primaryAdmin = makeUserWithRole('Administrator', 'admin1@test.com');
    $secondAdmin = makeUserWithRole('Administrator', 'admin2@test.com');
    $operatorLevel = Level::firstOrCreate(['level_name' => 'Operator']);
    $adminLevel = Level::where('level_name', 'Administrator')->firstOrFail();

    $this->actingAs($secondAdmin)->get('/user/create')->assertSuccessful();

    $this->actingAs($secondAdmin)->post('/user', [
        'id_level' => $operatorLevel->id,
        'name' => 'Kasir Baru',
        'email' => 'kasir-baru@test.com',
        'password' => 'secret123',
    ])->assertRedirect('/user');

    expect(User::where('email', 'kasir-baru@test.com')->exists())->toBeTrue();

    // Prevent self-demotion
    $this->actingAs($secondAdmin)->put("/user/{$secondAdmin->id}", [
        'id_level' => $operatorLevel->id,
        'name' => $secondAdmin->name,
        'email' => $secondAdmin->email,
    ])->assertSessionHasErrors('id_level');

    // Prevent renaming core level Administrator
    $this->actingAs($primaryAdmin)->put("/level/{$adminLevel->id}", [
        'level_name' => 'Super Admin',
    ])->assertSessionHasErrors('level_name');

    expect($adminLevel->fresh()->level_name)->toBe('Administrator');
});

test('service validation returns field errors and blocks system name Pajak PPN', function () {
    $admin = makeUserWithRole('Administrator', 'admin-svc@test.com');

    $this->actingAs($admin)->post('/service', [
        'service_name' => 'Pajak PPN',
        'price' => 5000,
    ])->assertSessionHasErrors('service_name');

    $this->actingAs($admin)->post('/service', [
        'service_name' => str_repeat('A', 60),
        'price' => 5000.5,
    ])->assertSessionHasErrors(['service_name', 'price']);
});

test('report handles invalid date filter safely and omits global expenses when filtered by payment method', function () {
    $pimpinan = makeUserWithRole('Pimpinan', 'pimpinan-rpt@test.com');
    $customer = Customer::create([
        'customer_name' => 'Rudi',
        'phone' => '081234567895',
        'address' => 'Jl. E',
    ]);

    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-QRIS-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 4,
        'order_pay' => 50000,
        'order_change' => 0,
        'payment_method' => 'QRIS',
        'tax_percentage' => 0,
        'tax_amount' => 0,
        'total' => 50000,
    ]);

    Expense::create([
        'expense_date' => now()->format('Y-m-d'),
        'amount' => 200000,
        'category' => 'Operasional',
    ]);

    $this->actingAs($pimpinan)->get('/report?start_date=invalid-date')
        ->assertRedirect('/report');

    $response = $this->actingAs($pimpinan)->get('/report?payment_method=QRIS');
    $response->assertSuccessful()
        ->assertViewHas('isFilteredByPaymentMethod', true)
        ->assertViewHas('labaBersih', null);
});

test('operator receives custom 403 page when accessing administrator routes', function () {
    $operator = makeUserWithRole('Operator', 'op-403@test.com');

    $this->actingAs($operator)->get('/user')
        ->assertForbidden()
        ->assertSee('403 - Akses Ditolak')
        ->assertSee('Kembali ke Dashboard');
});
