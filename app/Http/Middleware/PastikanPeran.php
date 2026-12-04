<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak akses (403) bila peran pengguna tidak termasuk daftar.
 * Contoh pemakaian di rute: ->middleware('peran:TP2,TP1')
 * Pembatasan ini di sisi server, bukan hanya menyembunyikan menu (NFR-S2).
 */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();

        if ($pengguna === null || ! in_array($pengguna->kodePeran()->value, $peran, true)) {
            abort(403);
        }

        return $next($request);
    }
}
