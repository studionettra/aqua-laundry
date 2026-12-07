<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\TransLaundryPickup;
use App\Models\TransOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupPickupActor(): array
{
    $level = Level::firstOrCreate(['level_name' => 'Operator']);
    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Kasir Test',
        'email' => 'kasir-pickup@test.com',
        'password' => bcrypt('password'),
    ]);
    $customer = Customer::create([
        'customer_name' => 'Siti Aminah',
        'phone' => '08199988877',
        'address' => 'Jl. Melati',
    ]);

    return [$user, $customer];
}

test('unpaid order pickup validates payment fields and updates status to 4', function () {
    [$user, $customer] = setupPickupActor();

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-PICKUP-1',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 3, // Siap Diambil
        'order_pay' => null,
        'total' => 30000,
    ]);

    // Missing payment fields should return validation errors (not swallowed by catch)
    $this->actingAs($user)->post('/pickup', [
        'id_order' => $order->id,
    ])->assertSessionHasErrors(['order_pay', 'payment_method']);

    // Valid payment completes pickup
    $this->actingAs($user)->post('/pickup', [
        'id_order' => $order->id,
        'order_pay' => 50000,
        'payment_method' => 'QRIS',
        'notes' => 'Diambil sendiri',
    ])->assertRedirect('/pickup');

    $order->refresh();
    expect($order->order_status)->toBe(4)
        ->and($order->order_pay)->toBe(50000)
        ->and($order->order_change)->toBe(20000)
        ->and($order->payment_method)->toBe('QRIS');

    $pickup = TransLaundryPickup::where('id_order', $order->id)->firstOrFail();
    expect($pickup->notes)->toContain('Diambil sendiri')
        ->and($pickup->notes)->toContain('(Lunas dibayar saat Pickup)');

    // Pickup show view renders cleanly
    $this->actingAs($user)->get("/pickup/{$pickup->id}")
        ->assertSuccessful()
        ->assertSee('ORD-PICKUP-1');

    // Deleting pickup reverts order_status back to 3 (Siap Diambil)
    $this->actingAs($user)->delete("/pickup/{$pickup->id}")
        ->assertRedirect('/pickup');

    expect($order->fresh()->order_status)->toBe(3);
});
