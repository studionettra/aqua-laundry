<?php

use App\Models\Customer;
use App\Models\Level;
use App\Models\TransOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest cannot access report page', function () {
    // Penjelasan: Menghubungi halaman laporan tanpa autentikasi harus mengarahkan kembali ke halaman login
    $response = $this->get('/report');

    $response->assertRedirect('/');
});

test('administrator can access report page and see metrics cards', function () {
    // Penjelasan: Membuat data level Administrator
    $level = Level::create(['level_name' => 'Administrator']);

    // Penjelasan: Membuat user Administrator baru
    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
    ]);

    // Penjelasan: Membuat data Customer baru
    $customer = Customer::create([
        'customer_name' => 'Customer Test',
        'phone' => '0812345678',
        'address' => 'Alamat Test',
    ]);

    // Penjelasan: Membuat data transaksi order baru
    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-001',
        'order_date' => now()->format('Y-m-d'),
        'order_end_date' => now()->addDays(2)->format('Y-m-d'),
        'order_status' => 0,
        'order_pay' => 50000,
        'order_change' => 0,
        'tax_percentage' => 10,
        'tax_amount' => 5000,
        'total' => 50000,
    ]);

    // Penjelasan: Mengakses halaman laporan dengan login sebagai Administrator
    $response = $this->actingAs($user)->get('/report');

    // Penjelasan: Memastikan status respons HTTP adalah 200 (OK)
    $response->assertStatus(200);

    // Penjelasan: Memastikan view menerima data ringkasan metrik yang dihitung dengan benar
    $response->assertViewHas('totalOrders', 1);
    $response->assertViewHas('totalRevenue', 50000);
    $response->assertViewHas('totalTax', 5000);
    $response->assertViewHas('netIncome', 45000);
    $response->assertViewHas('uniqueCustomersCount', 1);
    $response->assertViewHas('returningCustomersCount', 0);
    $response->assertViewHas('pickedUpCount', 0);
    $response->assertViewHas('newCount', 1);

    // Penjelasan: Memastikan teks-teks indikator pada kartu ringkasan dirender ke halaman
    $response->assertSee('Total Order');
    $response->assertSee('Avg Transaksi');
    $response->assertSee('Total Cash');
    $response->assertSee('Total Transfer');
    $response->assertSee('Total QRIS');
    $response->assertSee('Total Kotor (Lunas)');
    $response->assertSee('Total Pajak (Lunas)');
    $response->assertSee('Pendapatan Bersih');
    $response->assertSee('Total Pengeluaran');
    $response->assertSee('Laba Bersih');
    $response->assertSee('Tagihan Belum Lunas');
});

test('administrator can access print report page with calculated tax and net income', function () {
    $level = Level::create(['level_name' => 'Administrator']);

    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Admin User',
        'email' => 'admin-print@test.com',
        'password' => bcrypt('password'),
    ]);

    $customer = Customer::create([
        'customer_name' => 'Customer Print',
        'phone' => '0812345679',
        'address' => 'Alamat Print',
    ]);

    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-PRINT-001',
        'order_date' => now()->format('Y-m-d'),
        'order_end_date' => now()->addDays(2)->format('Y-m-d'),
        'order_status' => 0,
        'order_pay' => 50000,
        'order_change' => 0,
        'tax_percentage' => 10,
        'tax_amount' => 5000,
        'total' => 50000,
    ]);

    $response = $this->actingAs($user)->get('/report/print');

    $response->assertSuccessful();
    $response->assertViewHas('totalRevenue', 50000);
    $response->assertViewHas('totalTax', 5000);
    $response->assertViewHas('netIncome', 45000);
});

test('report average transaction divides paid revenue by paid orders count only', function () {
    $level = Level::create(['level_name' => 'Administrator']);
    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Admin Avg',
        'email' => 'admin-avg@test.com',
        'password' => bcrypt('password'),
    ]);
    $customer = Customer::create([
        'customer_name' => 'Customer Avg',
        'phone' => '0812345670',
        'address' => 'Alamat Avg',
    ]);

    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-PAID',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'order_pay' => 50000,
        'total' => 50000,
    ]);

    TransOrder::create([
        'id_customer' => $customer->id,
        'order_code' => 'ORD-UNPAID',
        'order_date' => now()->format('Y-m-d'),
        'order_status' => 0,
        'order_pay' => null,
        'total' => 50000,
    ]);

    $response = $this->actingAs($user)->get('/report');

    $response->assertSuccessful();
    $response->assertViewHas('totalOrders', 2);
    $response->assertViewHas('totalRevenue', 50000);
    $response->assertViewHas('averageTransactionValue', 50000);
});

test('report web table paginates at 20 rows while keeping full period metrics and full print output', function () {
    $level = Level::create(['level_name' => 'Administrator']);
    $user = User::create([
        'id_level' => $level->id,
        'name' => 'Admin Paginate',
        'email' => 'admin-paginate@test.com',
        'password' => bcrypt('password'),
    ]);
    $customer = Customer::create([
        'customer_name' => 'Customer Paginate',
        'phone' => '0812345671',
        'address' => 'Alamat Paginate',
    ]);

    for ($i = 1; $i <= 25; $i++) {
        TransOrder::create([
            'id_customer' => $customer->id,
            'order_code' => 'ORD-PAGE-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'order_date' => now()->format('Y-m-d'),
            'order_status' => 0,
            'order_pay' => 10000,
            'payment_method' => 'Cash',
            'total' => 10000,
        ]);
    }

    $pageOne = $this->actingAs($user)->get('/report?payment_method=Cash');
    $pageOne->assertSuccessful()
        ->assertViewHas('totalOrders', 25)
        ->assertViewHas('totalRevenue', 250000)
        ->assertSee('ORD-PAGE-025')
        ->assertSee('ORD-PAGE-006')
        ->assertDontSee('ORD-PAGE-005')
        ->assertSee('Menampilkan 1–20 dari 25 transaksi')
        ->assertSee('payment_method=Cash', false);

    $pageTwo = $this->actingAs($user)->get('/report?payment_method=Cash&page=2');
    $pageTwo->assertSuccessful()
        ->assertViewHas('totalOrders', 25)
        ->assertSee('ORD-PAGE-005')
        ->assertSee('ORD-PAGE-001')
        ->assertDontSee('ORD-PAGE-025')
        ->assertSee('Menampilkan 21–25 dari 25 transaksi');

    $printResponse = $this->actingAs($user)->get('/report/print?payment_method=Cash');
    $printResponse->assertSuccessful()
        ->assertViewHas('totalOrders', 25)
        ->assertSee('ORD-PAGE-025')
        ->assertSee('ORD-PAGE-001');
});
