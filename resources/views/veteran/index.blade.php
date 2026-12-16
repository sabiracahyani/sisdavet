{{--
    Data veteran baca saja (FR-015). Pencarian NPV atau NIK, filter jenis, provinsi domisili, dan status hidup.
    Cakupan mengikuti satuan pendaftar. Unduh Excel, Unduh CSV, dan Cetak / PDF memakai filter yang sama.
--}}
<x-layouts.app judul="Data veteran">
    @php
        $pengguna = auth()->user();
        $labelJenis = App\Services\DashboardService::LABEL_JENIS;
    @endphp

    <x-page-header judul="Data veteran"
                   :keterangan="$pengguna->satuanTerjangkauIds() === null ? 'Seluruh veteran hasil penetapan MS.' : 'Veteran hasil penetapan MS dari satuan dalam cakupan Anda.'">
        @unless ($veteran->isEmpty())
            {{-- Ketiganya memakai filter yang aktif dan memuat seluruh baris, bukan hanya halaman ini. --}}
            <x-slot:aksi>
                <div class="flex flex-wrap gap-2">
                    <x-button varian="sekunder" :href="route('veteran.ekspor-excel', $filter->parameter())">
                        Unduh Excel<span class="sr-only"> sesuai filter yang dipilih</span>
                    </x-button>
                    <x-button varian="sekunder" :href="route('veteran.ekspor', $filter->parameter())">
                        Unduh CSV<span class="sr-only"> sesuai filter yang dipilih</span>
                    </x-button>
                    <x-button varian="sekunder" :href="route('veteran.cetak', $filter->parameter())" target="_blank" rel="noopener">
                        Cetak / PDF<span class="sr-only"> (membuka tab baru)</span>
                    </x-button>
                </div>
            </x-slot:aksi>
        @endunless
    </x-page-header>

    @php
        $tanpa = fn (string $kunci) => request()->fullUrlWithoutQuery([$kunci, 'page']);
        $chip = array_values(array_filter([
            $filter->cari !== '' ? ['label' => 'Kata kunci: '.$filter->cari, 'hapus' => $tanpa('cari')] : null,
            $filter->jenis ? ['label' => 'Jenis: '.$labelJenis[$filter->jenis], 'hapus' => $tanpa('jenis')] : null,
            $filter->provinsi ? ['label' => 'Provinsi: '.($pilihanProvinsi->firstWhere('id', $filter->provinsi)?->nama ?? 'tidak dikenal'), 'hapus' => $tanpa('provinsi')] : null,
            $filter->status ? ['label' => 'Status: '.App\Support\FilterVeteran::STATUS[$filter->status], 'hapus' => $tanpa('status')] : null,
            $filter->kep ? ['label' => 'KEP: '.App\Support\FilterVeteran::KEP[$filter->kep], 'hapus' => $tanpa('kep')] : null,
        ]));
        $kelasPilihan = 'h-11 md:h-9 rounded-md border border-input bg-card px-3 text-sm text-foreground';
    @endphp

    <x-toolbar :action="route('veteran.index')" :cari="$filter->cari" label-cari="Cari NPV, NIK, atau nomor pendaftaran" :chip="$chip"
               petunjuk="NPV boleh diketik dengan titik (format XX.XXX.XXX) atau tanpa titik. Nomor pendaftaran ditulis dengan garis miring." class="angka-tetap placeholder:font-sans">
        <label for="jenis" class="sr-only">Jenis veteran</label>
        <select id="jenis" name="jenis" class="{{ $kelasPilihan }}">
            <option value="">Semua jenis</option>
            @foreach ($pilihanJenis as $j)
                <option value="{{ $j->kode }}" @selected($filter->jenis === $j->kode)>{{ $labelJenis[$j->kode] }}</option>
            @endforeach
        </select>
        <label for="provinsi" class="sr-only">Provinsi domisili</label>
        <select id="provinsi" name="provinsi" class="{{ $kelasPilihan }} max-w-64">
            <option value="">Semua provinsi</option>
            @foreach ($pilihanProvinsi as $p)
                <option value="{{ $p->id }}" @selected($filter->provinsi === $p->id)>{{ $p->nama }}</option>
            @endforeach
        </select>
        <label for="status" class="sr-only">Status hidup</label>
        <select id="status" name="status" class="{{ $kelasPilihan }}">
            <option value="">Hidup dan meninggal</option>
            @foreach (App\Support\FilterVeteran::STATUS as $kunci => $label)
                <option value="{{ $kunci }}" @selected($filter->status === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="kep" class="sr-only">Status KEP</label>
        <select id="kep" name="kep" class="{{ $kelasPilihan }}">
            <option value="">Semua status KEP</option>
            @foreach (App\Support\FilterVeteran::KEP as $kunci => $label)
                <option value="{{ $kunci }}" @selected($filter->kep === $kunci)>{{ $label }}</option>
            @endforeach
        </select>
    </x-toolbar>

    @if ($veteran->isEmpty())
        <div class="kartu p-4">
            @if ($filter->cari !== '')
                <p class="font-semibold">Tidak ada veteran dengan kata kunci "{{ $filter->cari }}"{{ $filter->jenis || $filter->provinsi || $filter->status || $filter->kep ? ' pada filter yang dipilih' : '' }}.</p>
                <p class="mt-1 text-sm text-muted-foreground">Periksa angka yang diketik atau pilih Atur ulang untuk menampilkan semua veteran.</p>
            @elseif ($filter->aktif())
                <p class="font-semibold">Tidak ada veteran pada filter yang dipilih.</p>
                <p class="mt-1 text-sm text-muted-foreground">Ubah pilihan filter atau pilih Atur ulang untuk menampilkan semua veteran.</p>
            @else
                <p class="font-semibold">Belum ada data veteran dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted-foreground">Data veteran terbit otomatis saat Admin Pusat menetapkan cavet Memenuhi syarat.</p>
            @endif
        </div>
    @else

        <x-table keterangan="Daftar veteran">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NPV</th>
                    <th scope="col">Jenis</th>
                    <th scope="col">Golongan</th>
                    <th scope="col">Provinsi domisili</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">KEP</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($veteran as $baris)
                    <tr>
                        <td>
                            <span class="font-semibold">{{ $baris->cavet->nama }}</span>
                            <span class="angka-tetap block text-xs text-muted-foreground">NIK {{ $baris->cavet->nik }}</span>
                        </td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->npv_tampil }}</td>
                        <td class="whitespace-nowrap">{{ $labelJenis[$baris->golongan->jenisVeteran->kode] ?? $baris->golongan->jenisVeteran->nama }}</td>
                        <td class="whitespace-nowrap">{{ $baris->golongan->nama }}</td>
                        <td>{{ $baris->cavet->provinsi->nama }}</td>
                        <td>{{ $baris->cavet->satuan->nama }}</td>
                        <td>
                            <x-status-tag :label="$baris->hidup ? 'Hidup' : 'Meninggal'" :nada="$baris->hidup ? 'ms' : 'draft'" />
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($baris->menungguKep())
                                {{-- Judul kolom sudah "KEP", jadi tag cukup "Menunggu" agar kolom tetap sempit. --}}
                                <x-status-tag label="Menunggu" nada="proses" />
                            @else
                                {{ $baris->tanggal_kep->translatedFormat('j M Y') }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-button varian="tautan" :href="route('veteran.show', $baris)">
                                Lihat<span class="sr-only"> {{ $baris->cavet->nama }}</span>
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $veteran->links('pagination.sisdavet') }}
    @endif
</x-layouts.app>
