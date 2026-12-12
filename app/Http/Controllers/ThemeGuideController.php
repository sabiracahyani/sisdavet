<?php

namespace App\Http\Controllers;

use App\Http\Requests\SimpanTemaRequest;
use App\Support\TemaToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Theme Guide (alat pengembang lokal, di luar PRD). Logika baca dan tulis token ada di TemaToken.
 * Simpanan dikirim otomatis lewat fetch (balasan JSON) atau lewat tombol simpan biasa tanpa JavaScript.
 */
class ThemeGuideController extends Controller
{
    public function __construct(private TemaToken $tema) {}

    public function index(): View
    {
        return view('theme-guide.index', [
            'nilai' => $this->tema->nilai(),
            'bawaan' => $this->tema->bawaan(),
        ]);
    }

    public function update(SimpanTemaRequest $request): JsonResponse|RedirectResponse
    {
        $hilang = $this->tema->simpan($request->validated());
        $pesan = 'Tema tersimpan ke app.css dan DESIGN.md.';

        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan, 'waktu' => now()->format('H.i.s'), 'tidak_ditemukan' => $hilang]);
        }

        return redirect()->route('theme-guide.index')->with('berhasil', $this->denganCatatan($pesan, $hilang));
    }

    public function bawaan(): RedirectResponse
    {
        $hilang = $this->tema->simpan($this->tema->bawaan());

        return redirect()->route('theme-guide.index')
            ->with('berhasil', $this->denganCatatan('Semua token dikembalikan ke nilai bawaan.', $hilang));
    }

    private function denganCatatan(string $pesan, array $hilang): string
    {
        return $hilang ? $pesan.' Bagian DESIGN.md yang tidak ditemukan: '.implode(', ', $hilang).'.' : $pesan;
    }
}
