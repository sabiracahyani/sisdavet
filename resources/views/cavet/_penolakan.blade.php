{{--
    Pemberitahuan cavet DITOLAK beserta catatannya (FR-004, FR-011).
    Berkas yang salah tidak dikembalikan untuk diperbaiki, tetapi diajukan kembali sebagai cavet baru (BR-03, BR-11).
    Variabel: $cavet dengan relasi status dan riwayatTerakhir.
--}}
@php $riwayat = $cavet->riwayatTerakhir; @endphp

@if ($cavet->status->kode === App\Enums\KodeStatusCavet::DITOLAK)
    <div class="mb-6 rounded-(--radius-kartu) border border-destructive bg-status-tolak p-4 text-sm text-destructive">
        <p class="font-semibold">Berkas ini ditolak dan tidak dapat diubah.</p>
        @if ($riwayat?->catatan)
            <p class="mt-1 whitespace-pre-line">Catatan penolakan: {{ $riwayat->catatan }}</p>
        @endif
        <p class="mt-1">
            Bila berkas sudah dibenahi, ajukan kembali sebagai cavet baru dengan NIK yang sama.
            @can('create', App\Models\Cavet::class)
                <x-button varian="tautan" :href="route('cavet.create')">Daftarkan cavet baru</x-button>
            @endcan
        </p>
    </div>
@endif
