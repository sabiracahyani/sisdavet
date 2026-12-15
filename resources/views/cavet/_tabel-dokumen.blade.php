{{--
    Tabel dokumen cavet (DESIGN.md, layar detail): semua jenis dokumen cavet ditampilkan
    agar dokumen wajib yang belum ada terlihat. TODO validasi: Q-13
    Variabel: $cavet dengan relasi dokumen, $jenisDokumen.
--}}
@php $dokumenPerJenis = $cavet->dokumen->keyBy('jenis_dokumen_id'); @endphp

<x-table keterangan="Dokumen cavet {{ $cavet->nama }}">
    <thead>
        <tr>
            <th scope="col">Jenis dokumen</th>
            <th scope="col">Keterangan</th>
            <th scope="col">Nama berkas</th>
            <th scope="col">Ukuran</th>
            <th scope="col">Aksi</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($jenisDokumen as $jenis)
            @php $dok = $dokumenPerJenis->get($jenis->id); @endphp
            <tr>
                <td class="font-medium">{{ $jenis->nama }}</td>
                <td class="whitespace-nowrap">
                    @if ($jenis->nama === App\Models\JenisDokumen::NAMA_FV7)
                        Diunggah TP-I
                    @else
                        {{ $jenis->wajib ? 'Wajib' : 'Tidak wajib' }}
                    @endif
                </td>
                <td class="wrap-anywhere">
                    @if ($dok)
                        {{ $dok->nama_file }}
                    @else
                        <span class="text-muted-foreground">Belum diunggah</span>
                    @endif
                </td>
                <td class="whitespace-nowrap">{{ $dok?->ukuranTampil() }}</td>
                <td class="whitespace-nowrap">
                    @if ($dok)
                        <x-button varian="tautan" :href="route('cavet.dokumen.unduh', [$cavet, $dok])">
                            Unduh<span class="sr-only"> {{ $jenis->nama }}</span>
                        </x-button>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</x-table>
