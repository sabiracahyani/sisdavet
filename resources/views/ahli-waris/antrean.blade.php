{{--
    Antrean pengajuan ahli waris (FR-019, FR-020). Dipakai antrean verifikasi TP-II dan TP-I serta antrean penetapan Pusat.
    Keputusan diambil di layar detail pengajuan.
    Variabel: $pengajuan (paginator), $ringkasan (jumlah per hasil dalam cakupan), $cari, $judul, $keterangan, $ruteIndex, $kosongJudul, $kosongKeterangan.
--}}
<x-layouts.app :judul="$judul">
    <x-page-header :judul="$judul" :keterangan="$keterangan">
        @can('create', App\Models\PengajuanAhliWaris::class)
            <x-slot:aksi>
                <x-button :href="route('ahli-waris.create')">Ajukan ahli waris</x-button>
            </x-slot:aksi>
        @endcan
    </x-page-header>

    {{-- Ringkasan seluruh pengajuan dalam cakupan, bukan hanya isi antrean di bawahnya. --}}
    <section aria-labelledby="judul-ringkasan-pengajuan" class="mb-4">
        <h2 id="judul-ringkasan-pengajuan" class="sr-only">Ringkasan pengajuan ahli waris</h2>
        <x-ringkasan judul="Ringkasan pengajuan ahli waris" :item="[
            ['label' => 'Total pengajuan', 'keterangan' => 'Semua status', 'nilai' => $ringkasan['total']],
            ['label' => 'Dalam proses', 'keterangan' => 'Draft, diverifikasi, dikembalikan', 'nilai' => $ringkasan['proses']],
            ['label' => 'Disetujui', 'nilai' => $ringkasan['disetujui']],
            ['label' => 'Ditolak', 'nilai' => $ringkasan['ditolak']],
        ]" />
        <p class="mt-2 text-xs text-muted-foreground">
            Seluruh pengajuan ahli waris {{ auth()->user()->satuanTerjangkauIds() === null ? 'di semua satuan' : 'dari satuan dalam cakupan Anda' }}.
            Dalam proses mencakup draft, yang sedang diverifikasi, dan yang dikembalikan untuk perbaikan.
        </p>
    </section>

    @php
        $chip = $cari !== '' ? [['label' => 'Kata kunci: '.$cari, 'hapus' => request()->fullUrlWithoutQuery(['cari', 'page'])]] : [];
    @endphp
    <x-toolbar :action="route($ruteIndex)" :cari="$cari" label-cari="Cari nama veteran, NIK, atau NPV" :chip="$chip" />

    @if ($pengajuan->isEmpty())
        <div class="kartu p-4">
            @if ($cari !== '')
                <p class="font-semibold">Tidak ada pengajuan di antrean yang cocok dengan "{{ $cari }}".</p>
                <p class="mt-1 text-sm text-muted-foreground">Periksa ejaan atau pilih Atur ulang untuk menampilkan seluruh antrean.</p>
            @else
                <p class="font-semibold">{{ $kosongJudul }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ $kosongKeterangan }}</p>
            @endif
        </div>
    @else
        <x-table keterangan="Antrean pengajuan ahli waris, urut dari yang paling lama menunggu">
            <thead>
                <tr>
                    <th scope="col">Veteran</th>
                    <th scope="col">NPV</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Batas perbaikan</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengajuan as $baris)
                    @php
                        $cavet = $baris->veteran->cavet;
                        $batas = $baris->status->kode === App\Enums\KodeStatusPengajuan::DIKEMBALIKAN ? $baris->riwayatTerakhir?->batas_perbaikan : null;
                    @endphp
                    <tr>
                        <td>
                            <span class="font-semibold">{{ $cavet->nama }}</span>
                            <span class="angka-tetap block text-xs text-muted-foreground">NIK {{ $cavet->nik }}</span>
                        </td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->veteran->npv_tampil }}</td>
                        <td>{{ $cavet->satuan->nama }}</td>
                        <td><x-status-tag :status="$baris->status->kode" /></td>
                        <td class="whitespace-nowrap">
                            @if ($batas)
                                <div class="flex flex-col items-start gap-1">
                                    <span>{{ $batas->translatedFormat('j M Y') }}</span>
                                    <x-sisa-hari :batas="$batas" />
                                </div>
                            @else
                                <span class="text-muted-foreground">Tidak ada</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-button varian="tautan" :href="route('ahli-waris.show', $baris)">
                                Buka<span class="sr-only"> pengajuan {{ $cavet->nama }}</span>
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $pengajuan->links('pagination.sisdavet') }}
    @endif
</x-layouts.app>
