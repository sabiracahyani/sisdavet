{{--
    Daftar antrean Admin Pusat (verifikasi akhir dan penetapan): pencarian, tabel, keadaan kosong, penomoran.
    Variabel: $cavet (paginator), $cari, $ruteIndex, $ruteAksi, $labelAksi, $kosongJudul, $kosongKeterangan.
--}}
@php $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink'; @endphp

<form method="get" action="{{ route($ruteIndex) }}" role="search" aria-label="Cari di antrean"
      class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
    <div class="min-w-56 flex-1 space-y-1">
        <label for="cari" class="block text-sm font-semibold">Cari nama atau NIK</label>
        <input id="cari" name="cari" type="search" value="{{ $cari }}" class="{{ $kelasIsian }}">
    </div>
    <div class="flex gap-3">
        <x-button varian="sekunder" type="submit">Cari</x-button>
        @if ($cari !== '')
            <x-button varian="tautan" :href="route($ruteIndex)">Reset</x-button>
        @endif
    </div>
</form>

@if ($cavet->isEmpty())
    <div class="rounded-card border border-line bg-surface p-6">
        @if ($cari !== '')
            <p class="font-semibold">Tidak ada berkas di antrean yang cocok dengan "{{ $cari }}".</p>
            <p class="mt-1 text-sm text-muted">Periksa ejaan atau pilih Reset untuk menampilkan seluruh antrean.</p>
        @else
            <p class="font-semibold">{{ $kosongJudul }}</p>
            <p class="mt-1 text-sm text-muted">{{ $kosongKeterangan }}</p>
        @endif
    </div>
@else
    <x-table keterangan="Antrean berkas, urut dari yang paling lama menunggu">
        <thead>
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">NIK</th>
                <th scope="col">Satuan</th>
                <th scope="col">Status</th>
                <th scope="col">Menunggu sejak</th>
                <th scope="col">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($cavet as $baris)
                <tr>
                    <td class="font-semibold">{{ $baris->nama }}</td>
                    <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                    <td>{{ $baris->satuan->nama }}</td>
                    <td><x-status-badge :status="$baris->status->kode" /></td>
                    <td class="whitespace-nowrap">{{ $baris->riwayatTerakhir?->created_at?->translatedFormat('j M Y') }}</td>
                    <td class="whitespace-nowrap">
                        <x-button varian="tautan" :href="route($ruteAksi, $baris)">
                            {{ $labelAksi }}<span class="sr-only"> {{ $baris->nama }}</span>
                        </x-button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </x-table>

    {{ $cavet->links('pagination.sisdavet') }}
@endif
