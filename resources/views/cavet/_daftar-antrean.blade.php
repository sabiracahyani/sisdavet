{{--
    Daftar antrean Admin Pusat (verifikasi akhir dan penetapan): pencarian, tabel, keadaan kosong, penomoran.
    Variabel: $cavet (paginator), $cari, $ruteIndex, $ruteAksi, $labelAksi, $kosongJudul, $kosongKeterangan.
--}}

@php
    $chip = $cari !== '' ? [['label' => 'Kata kunci: '.$cari, 'hapus' => request()->fullUrlWithoutQuery(['cari', 'page'])]] : [];
@endphp
<x-toolbar :action="route($ruteIndex)" :cari="$cari" label-cari="Cari nama, NIK, atau nomor pendaftaran" :chip="$chip" />

@if ($cavet->isEmpty())
    <div class="kartu p-4">
        @if ($cari !== '')
            <p class="font-semibold">Tidak ada berkas di antrean yang cocok dengan "{{ $cari }}".</p>
            <p class="mt-1 text-sm text-muted-foreground">Periksa ejaan atau pilih Atur ulang untuk menampilkan seluruh antrean.</p>
        @else
            <p class="font-semibold">{{ $kosongJudul }}</p>
            <p class="mt-1 text-sm text-muted-foreground">{{ $kosongKeterangan }}</p>
        @endif
    </div>
@else
    <x-table keterangan="Antrean berkas, urut dari yang paling lama menunggu">
        <thead>
            <tr>
                <th scope="col">Nama</th>
                <th scope="col">Nomor pendaftaran</th>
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
                    <td class="font-medium">{{ $baris->nama }}</td>
                    <td class="angka-tetap whitespace-nowrap">{{ $baris->nomor_pendaftaran ?? '-' }}</td>
                    <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                    <td>{{ $baris->satuan->nama }}</td>
                    <td><x-status-tag :status="$baris->status->kode" /></td>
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
