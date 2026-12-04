<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnggahDokumenCavetRequest;
use App\Models\Cavet;
use App\Models\DokumenCavet;
use App\Services\CavetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Unggah dan unduh dokumen cavet lewat rute berotorisasi (FR-007, NFR-S3).
class DokumenCavetController extends Controller
{
    public function store(UnggahDokumenCavetRequest $request, Cavet $cavet, CavetService $layanan): RedirectResponse
    {
        Gate::authorize('unggahDokumen', $cavet);

        $dokumen = $layanan->unggahDokumen($cavet, (int) $request->validated('jenis_dokumen_id'), $request->file('berkas'));

        return redirect()
            ->route('cavet.show', [$cavet, 'tab' => 'dokumen'])
            ->with('berhasil', "Dokumen {$dokumen->jenisDokumen->nama} tersimpan.");
    }

    public function show(Cavet $cavet, DokumenCavet $dokumen): StreamedResponse
    {
        Gate::authorize('view', $cavet);

        // Dokumen harus milik cavet di alamat, agar id dokumen cavet lain tidak bisa ditebak.
        abort_unless($dokumen->cavet_id === $cavet->id, 404);

        $disk = Storage::disk(config('sisdavet.disk_dokumen'));
        abort_unless($disk->exists($dokumen->path), 404);

        return $disk->download($dokumen->path, $dokumen->nama_file);
    }
}
