<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnggahDokumenPengajuanRequest;
use App\Models\DokumenPengajuan;
use App\Models\PengajuanAhliWaris;
use App\Services\PengajuanAhliWarisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Unggah dan unduh dokumen pengajuan ahli waris lewat rute berotorisasi (FR-018, NFR-S3).
class DokumenPengajuanController extends Controller
{
    public function store(UnggahDokumenPengajuanRequest $request, PengajuanAhliWaris $pengajuan, PengajuanAhliWarisService $layanan): RedirectResponse
    {
        Gate::authorize('update', $pengajuan);

        $dokumen = $layanan->unggahDokumen($pengajuan, (int) $request->validated('jenis_dokumen_id'), $request->file('berkas'));

        return redirect()
            ->to(route('ahli-waris.show', $pengajuan).'#dokumen')
            ->with('berhasil', "Dokumen {$dokumen->jenisDokumen->nama} tersimpan.");
    }

    public function show(PengajuanAhliWaris $pengajuan, DokumenPengajuan $dokumen): StreamedResponse
    {
        Gate::authorize('view', $pengajuan);

        // Dokumen harus milik pengajuan di alamat, agar id dokumen lain tidak bisa ditebak.
        abort_unless($dokumen->pengajuan_ahli_waris_id === $pengajuan->id, 404);

        $disk = Storage::disk(config('sisdavet.disk_dokumen'));
        abort_unless($disk->exists($dokumen->path), 404);

        return $disk->download($dokumen->path, $dokumen->nama_file);
    }
}
