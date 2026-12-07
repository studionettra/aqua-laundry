<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

test('https scheme is forced only in production environment', function () {
    expect(url('/'))->toStartWith('http://');

    $originalEnv = app()->environment();
    app()->detectEnvironment(fn () => 'production');

    try {
        (new AppServiceProvider(app()))->boot();
        expect(url('/dashboard'))->toStartWith('https://');
    } finally {
        URL::forceScheme(null);
        app()->detectEnvironment(fn () => $originalEnv);
    }
});

test('proxy headers are trusted when behind https reverse proxy', function () {
    $response = $this->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'aqua-laundry.imamramahermawan.my.id',
        'X-Forwarded-Port' => '443',
    ])->get('/');

    $response->assertSuccessful();
});
