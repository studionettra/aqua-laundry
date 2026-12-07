<?php

test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertSuccessful();
    $response->assertSee('Masuk ke Dashboard');
    $response->assertSee('Akses Cepat Login');
    $response->assertSee('Administrator');
    $response->assertSee('Operator Kasir');
    $response->assertSee('Pimpinan (Owner)');
    $response->assertDontSee('Login sbg');
    $response->assertDontSee('Akses Cepat Demo (1-Klik)');
});
