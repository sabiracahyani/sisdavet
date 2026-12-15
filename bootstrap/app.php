<?php

use App\Http\Middleware\PastikanPeran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel memasang HTTPS di proxy. Tanpa ini URL dan redirect dibuat sebagai http.
        // Hanya header For, Port, dan Proto yang dipercaya. Header Host dan Prefix tidak,
        // karena keduanya bisa dipakai menyuntikkan URL palsu (advisori laravel/framework).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'peran' => PastikanPeran::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kiriman di atas post_max_size (berkas unggahan terlalu besar) mendapat halaman yang jelas.
        // Tanpa ini, halaman debug memuat seluruh isi kiriman dan PHP kehabisan memori (galat 500).
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            $asal = (string) $request->headers->get('referer');
            // Hanya tautan kembali ke situs ini sendiri.
            $kembali = str_starts_with($asal, url('/').'/') ? $asal : null;

            return response()->view('errors.413', ['kembali' => $kembali], 413);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
