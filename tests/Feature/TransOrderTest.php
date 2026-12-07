<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\Setting;
use App\Models\TransLaundryPickup;
use App\Models\TransOrder;
use App\Models\TypeOfService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createAdminAndCustomer(): array
{
    $level = Level::firstOrCreate(['level_name' => 'Administrator']);
    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Admin Test',
        'email' => 'admin-order@test.com',
        'password' => bcrypt('password'),
    ]);
    $customer = Customer::create([
        'customer_name' => 'Budi Santoso',
        'phone' => '08123456789',
        'address' => 'Jl. Merdeka',
    ]);

    return [$user, $customer];
}

test('store order preserves decimal qty, syncs subtotal rounding, and prevents duplicate codes after soft delete', function () {
    [$user, $customer] = createAdminAndCustomer();

    $service = TypeOfService::create([
        'service_name' => 'Cuci Komplit',
        'price' => 5500,
    ]);

    Setting::updateOrCreate(['key' => 'tax_percentage'], ['value' => '10']);
    Setting::updateOrCreate(['key' => 'tax_is_active'], ['value' => '1']);

    // 5500 * 1.3 = 7150 -> rounded to nearest 100 = 7200
    // tax 10% = 720 -> 7920 -> rounded to nearest 100 = 7900
    $this->actingAs($user)->post('/transaction', [
        'id_customer' => $customer->id,
        'order_date' => now()->format('Y-m-d'),
        'order_end_date' => now()->addDay()->format('Y-m-d'),
        'service_id' => [$service->id],
        'qty' => [1.3],
        'order_pay' => 10000,
        'payment_method' => 'Cash',
    ])->assertRedirect('/transaction');

    $firstOrder = TransOrder::with('details')->firstOrFail();
    expect($firstOrder->details->first()->qty)->toBe(1.3)
        ->and($firstOrder->details->first()->subtotal)->toBe(7200.0)
        ->and($firstOrder->tax_amount)->toBe(720)
        ->and($firstOrder->total)->toBe(7900)
        ->and($firstOrder->order_change)->toBe(2100);

    // Soft-delete order pertama lalu buat order baru pada hari yang sama
    $firstCode = $firstOrder->order_code;
    $firstOrder->delete();

    $this->actingAs($user)->post('/transaction', [
        'id_customer' => $customer->id,
        'order_date' => now()->format('Y-m-d'),
        'order_end_date' => now()->addDay()->format('Y-m-d'),
        'service_id' => [$service->id],
        'qty' => [2],
    ])->assertRedirect('/transaction');

    $secondOrder = TransOrder::latest('id')->firstOrFail();
    expect($secondOrder->order_code)->not->toBe($firstCode);
});

test('order end date cannot be earlier than order date', function () {
    [$user, $customer] = createAdminAndCustomer();
    $service = TypeOfService::create(['service_name' => 'Cuci Kering', 'price' => 5000]);

    $response = $this->actingAs($user)->post('/transaction', [
        'id_customer' => $customer->id,
        'order_date' => '2026-12-10',
        'order_end_date' => '2026-12-09',
        'service_id' => [$service->id],
        'qty' => [1],
    ]);

    $response->assertSessionHasErrors('order_end_date');
});

test('update status only allows statuses 0 to 3 and locks already picked up orders', function () {
    [$user, $customer] = createAdminAndCustomer();

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-STATUS-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'total' => 20000,
    ]);

    // Status 4 tidak boleh diset langsung lewat updateStatus
    $this->actingAs($user)
        ->patch("/transaction/{$order->id}/status", ['order_status' => 4])
        ->assertSessionHasErrors('order_status');

    // Status 3 (Siap Diambil) valid
    $this->actingAs($user)
        ->patch("/transaction/{$order->id}/status", ['order_status' => 3])
        ->assertRedirect();

    expect($order->fresh()->order_status)->toBe(3);

    // Order yang sudah diambil (4) tidak bisa diubah lagi
    $order->update(['order_status' => 4]);
    $this->actingAs($user)
        ->patch("/transaction/{$order->id}/status", ['order_status' => 2])
        ->assertRedirect();

    expect($order->fresh()->order_status)->toBe(4);
});

test('show and print order only display pickup info when order status is 4', function () {
    [$user, $customer] = createAdminAndCustomer();

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-PRINT-STATUS',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 1, // Dicuci
        'order_pay' => 20000,
        'order_change' => 0,
        'payment_method' => 'Cash',
        'total' => 20000,
    ]);

    $this->actingAs($user)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('Pengambilan: Diproses');

    $order->update(['order_status' => 4]);
    TransLaundryPickup::create([
        'id_order' => $order->id,
        'id_customer' => $customer->id,
        'pickup_date' => now()->format('Y-m-d'),
        'notes' => 'Diambil oleh Budi',
    ]);

    $this->actingAs($user)->get("/transaction/{$order->id}")
        ->assertSuccessful()
        ->assertSee('Diambil oleh Budi');

    $this->actingAs($user)->get("/transaction/{$order->id}/print")
        ->assertSuccessful()
        ->assertSee('Pengambilan: Diambil')
        ->assertSee('Diambil oleh Budi');
});
