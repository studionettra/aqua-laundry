<?php

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Level;
use App\Models\TransOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('all administrator pages render cleanly with refined sidebar and unified Indonesian UI', function () {
    $level = Level::firstOrCreate(['level_name' => 'Administrator']);
    $admin = User::create([
        'id_level' => $level->id,
        'name' => 'Admin Utama',
        'email' => 'admin-ui@test.com',
        'password' => bcrypt('password'),
    ]);

    $routes = [
        '/dashboard',
        '/level',
        '/level/create',
        '/user',
        '/service',
        '/service/create',
        '/tax',
        '/customer',
        '/customer/create',
        '/transaction',
        '/transaction/create',
        '/pickup',
        '/expense',
        '/expense/create',
        '/report',
    ];

    foreach ($routes as $uri) {
        $response = $this->actingAs($admin)->get($uri);
        $response->assertSuccessful();
        $response->assertSee('aqua-sidebar-nav');
        $response->assertDontSee('#9333ea');
        $response->assertDontSee('static/js/pages/dashboard.js');
    }
});

test('pimpinan dashboard and sidebar render without violet badges', function () {
    $level = Level::firstOrCreate(['level_name' => 'Pimpinan']);
    $pimpinan = User::create([
        'id_level' => $level->id,
        'name' => 'Owner Laundry',
        'email' => 'owner-ui@test.com',
        'password' => bcrypt('password'),
    ]);

    $response = $this->actingAs($pimpinan)->get('/dashboard');

    $response->assertSuccessful();
    $response->assertSee('Ringkasan Bulan Ini');
    $response->assertSee('Tren Pendapatan (7 Hari Terakhir)');
    $response->assertDontSee('#9333ea');
    $response->assertDontSee('#f3e8ff');
});

test('all date inputs and date displays use dd-mm-yyyy format consistently', function () {
    $level = Level::firstOrCreate(['level_name' => 'Administrator']);
    $admin = User::create([
        'id_level' => $level->id,
        'name' => 'Admin Date UI',
        'email' => 'admin-date-ui@test.com',
        'password' => bcrypt('password'),
    ]);

    $customer = Customer::create([
        'customer_name' => 'Pelanggan Tanggal',
        'phone' => '081299998888',
        'address' => 'Jl. Tanggal No. 1',
    ]);

    $dateIso = now()->format('Y-m-d');
    $dateUi = now()->format('d-m-Y');

    $order = TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'LAUNDRY-DATE-0001',
        'order_date' => $dateIso,
        'order_end_date' => $dateIso,
        'order_status' => 0,
        'total' => 25000,
    ]);

    $expense = Expense::create([
        'expense_date' => $dateIso,
        'category' => 'Operasional',
        'amount' => 15000,
        'description' => 'Sabun cuci',
    ]);

    foreach (['/transaction/create', '/report', '/expense/create', "/expense/{$expense->id}/edit"] as $formRoute) {
        $this->actingAs($admin)->get($formRoute)
            ->assertSuccessful()
            ->assertSee('js-date-input')
            ->assertSee('placeholder="dd-mm-yyyy"', false)
            ->assertSee("altFormat: 'd-m-Y'", false)
            ->assertDontSee('type="date"', false);
    }

    foreach (['/dashboard', '/transaction', "/transaction/{$order->id}", '/report', '/report/print', '/expense'] as $displayRoute) {
        $this->actingAs($admin)->get($displayRoute)
            ->assertSuccessful()
            ->assertSee($dateUi);
    }

    $this->get('/track?code=LAUNDRY-DATE-0001')
        ->assertSuccessful()
        ->assertSee($dateUi);

    $this->getJson('/api/v1/orders/LAUNDRY-DATE-0001')
        ->assertSuccessful()
        ->assertJsonPath('data.dates.order_date_formatted', $dateUi)
        ->assertJsonPath('data.dates.estimated_finish_date_formatted', $dateUi);
});
