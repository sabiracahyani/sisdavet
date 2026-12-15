{{--
    Pemberitahuan cavet DIKEMBALIKAN atau DITOLAK beserta catatannya (FR-004, FR-010, FR-011, FR-022).
    Variabel: $cavet dengan relasi status dan riwayatTerakhir.
--}}
@php
    $kode = $cavet->status->kode;
    $riwayat = $cavet->riwayatTerakhir;
@endphp

@if ($kode === App\Enums\KodeStatusCavet::DIKEMBALIKAN && $riwayat)
    @php $lewat = $riwayat->batas_perbaikan && App\Support\HariKerja::lewatBatas($riwayat->batas_perbaikan); @endphp
    <div @class([
        'mb-6 rounded-(--radius-kartu) border p-4 text-sm',
        'border-destructive bg-status-tolak text-destructive' => $lewat,
        'border-status-kembali-foreground/40 bg-status-kembali text-status-kembali-foreground' => ! $lewat,
    ])>
        <div class="flex flex-wrap items-center gap-3">
            <p class="font-semibold">Berkas dikembalikan untuk diperbaiki.</p>
            <x-sisa-hari :batas="$riwayat->batas_perbaikan" />
        </div>
        <p class="mt-1 whitespace-pre-line">Catatan: {{ $riwayat->catatan }}</p>
        @if ($riwayat->batas_perbaikan)
            <p class="mt-1">
                Batas perbaikan {{ $riwayat->batas_perbaikan->translatedFormat('l, j F Y') }}
                ({{ config('sisdavet.batas_perbaikan_hari_kerja') }} hari kerja sejak {{ $riwayat->created_at->translatedFormat('j F Y') }}).
            </p>
        @endif
        @if ($lewat)
            {{-- TODO validasi: Q-04 (penolakan manual setelah lewat batas) --}}
            <p class="mt-1">Batas sudah terlampaui. Berkas tidak dapat diubah atau diajukan ulang, dan dapat ditolak oleh TP-II atau TP-I.</p>
        @endif
    </div>
@elseif ($kode === App\Enums\KodeStatusCavet::DITOLAK)
    <div class="mb-6 rounded-(--radius-kartu) border border-destructive bg-status-tolak p-4 text-sm text-destructive">
        <p class="font-semibold">Berkas ini ditolak dan tidak dapat diubah atau diajukan ulang.</p>
        @if ($riwayat?->catatan)
            <p class="mt-1 whitespace-pre-line">Catatan penolakan: {{ $riwayat->catatan }}</p>
        @endif
        {{-- TODO validasi: Q-02 (BR-11) --}}
        <p class="mt-1">Pendaftaran baru dilakukan sebagai cavet baru dengan NIK yang sama.</p>
    </div>
@endif
