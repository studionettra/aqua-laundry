<?php

use App\Models\Level;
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
