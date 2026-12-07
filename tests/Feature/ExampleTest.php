<?php

test('login page shows quick login role cards when demo mode is enabled', function () {
    config(['app.demo_mode' => true]);

    $response = $this->get('/');

    $response->assertSuccessful();
    $response->assertSee('Masuk ke Dashboard');
    $response->assertSee('Akses Cepat Login');
    $response->assertSee('Administrator');
    $response->assertSee('Operator Kasir');
    $response->assertSee('Pimpinan (Owner)');
    $response->assertSee('quickLogin(');
    $response->assertDontSee('class="auth-shell auth-shell--single"', false);
    $response->assertDontSee('Login sbg');
    $response->assertDontSee('Akses Cepat Demo (1-Klik)');
});

test('login page hides quick login and demo credentials when demo mode is disabled', function () {
    config(['app.demo_mode' => false]);

    $response = $this->get('/');

    $response->assertSuccessful();
    $response->assertSee('Masuk ke Dashboard');
    $response->assertSee('class="auth-shell auth-shell--single"', false);
    $response->assertDontSee('Akses Cepat Login');
    $response->assertDontSee('quickLogin(');
    $response->assertDontSee('admin@gmail.com');
    $response->assertDontSee('operator@gmail.com');
    $response->assertDontSee('pimpinan@gmail.com');
    $response->assertDontSee('12345678');
});
