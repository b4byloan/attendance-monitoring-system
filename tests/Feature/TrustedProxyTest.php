<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

it('uses the forwarded https scheme and host from a trusted loopback proxy', function () {
    Route::get('/_test/proxy-url', fn (Request $request) => response()->json([
        'secure' => $request->isSecure(),
        'root' => $request->root(),
        'url' => url('/login'),
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->get('/_test/proxy-url', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'abc123.ngrok-free.app',
            'X-Forwarded-Port' => '443',
        ])
        ->assertOk()
        ->assertJson([
            'secure' => true,
            'root' => 'https://abc123.ngrok-free.app',
            'url' => 'https://abc123.ngrok-free.app/login',
        ]);
});

it('ignores forwarded https headers from an untrusted proxy address', function () {
    Route::get('/_test/untrusted-proxy-url', fn (Request $request) => response()->json([
        'secure' => $request->isSecure(),
        'root' => $request->root(),
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->get('/_test/untrusted-proxy-url', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'spoofed.example.com',
            'X-Forwarded-Port' => '443',
        ])
        ->assertOk()
        ->assertJson([
            'secure' => false,
            'root' => 'http://localhost',
        ]);
});

it('keeps generating http urls for direct local requests', function () {
    Route::get('/_test/direct-url', fn (Request $request) => response()->json([
        'secure' => $request->isSecure(),
        'root' => $request->root(),
    ]));

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->get('/_test/direct-url')
        ->assertOk()
        ->assertJson([
            'secure' => false,
            'root' => 'http://localhost',
        ]);
});
