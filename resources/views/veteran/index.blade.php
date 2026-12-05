{{--
    Data veteran baca saja (FR-015). Pencarian NPV atau NIK, filter jenis, provinsi domisili, dan status hidup.
    Cakupan mengikuti satuan pendaftar. Unduh Excel, Unduh CSV, dan Cetak / PDF memakai filter yang sama.
--}}
<x-layouts.app judul="Data veteran">
    @php
        $pengguna = auth()->user();
        $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink';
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

    <form method="get" action="{{ route('veteran.index') }}" role="search" aria-label="Cari dan saring veteran"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
        <div class="min-w-56 flex-1 space-y-1">
            <label for="cari" class="block text-sm font-semibold">Cari NPV atau NIK</label>
            <p id="cari-bantuan" class="text-xs text-muted">NPV boleh diketik dengan titik (format XX.XXX.XXX) atau tanpa titik.</p>
            <input id="cari" name="cari" type="search" value="{{ $filter->cari }}" inputmode="numeric" aria-describedby="cari-bantuan" class="{{ $kelasIsian }} angka-tetap">
        </div>
        <div class="space-y-1">
            <label for="jenis" class="block text-sm font-semibold">Jenis veteran</label>
            <select id="jenis" name="jenis" class="{{ $kelasIsian }}">
                <option value="">Semua jenis</option>
                @foreach ($pilihanJenis as $j)
                    <option value="{{ $j->kode }}" @selected($filter->jenis === $j->kode)>{{ $labelJenis[$j->kode] }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1">
            <label for="provinsi" class="block text-sm font-semibold">Provinsi domisili</label>
            <select id="provinsi" name="provinsi" class="{{ $kelasIsian }} max-w-64">
                <option value="">Semua provinsi</option>
                @foreach ($pilihanProvinsi as $p)
                    <option value="{{ $p->id }}" @selected($filter->provinsi === $p->id)>{{ $p->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1">
            <label for="status" class="block text-sm font-semibold">Status</label>
            <select id="status" name="status" class="{{ $kelasIsian }}">
                <option value="">Hidup dan meninggal</option>
                @foreach (App\Support\FilterVeteran::STATUS as $kunci => $label)
                    <option value="{{ $kunci }}" @selected($filter->status === $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3">
            <x-button varian="sekunder" type="submit">Terapkan</x-button>
            @if ($filter->aktif())
                <x-button varian="tautan" :href="route('veteran.index')">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($veteran->isEmpty())
        <div class="rounded-card border border-line bg-surface p-6">
            @if ($filter->cari !== '')
                <p class="font-semibold">Tidak ada veteran dengan NPV atau NIK "{{ $filter->cari }}"{{ $filter->jenis || $filter->provinsi || $filter->status ? ' pada filter yang dipilih' : '' }}.</p>
                <p class="mt-1 text-sm text-muted">Periksa angka yang diketik atau pilih Reset untuk menampilkan semua veteran.</p>
            @elseif ($filter->aktif())
                <p class="font-semibold">Tidak ada veteran pada filter yang dipilih.</p>
                <p class="mt-1 text-sm text-muted">Ubah pilihan filter atau pilih Reset untuk menampilkan semua veteran.</p>
            @else
                <p class="font-semibold">Belum ada data veteran dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted">Data veteran terbit otomatis saat Admin Pusat menetapkan cavet Memenuhi syarat.</p>
            @endif
        </div>
    @else
        <p class="mb-2 text-sm text-muted" aria-live="polite">
            {{ number_format($veteran->total(), 0, ',', '.') }} veteran{{ $filter->aktif() ? ' sesuai filter' : '' }}.
        </p>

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
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($veteran as $baris)
                    <tr>
                        <td>
                            <span class="font-semibold">{{ $baris->cavet->nama }}</span>
                            <span class="angka-tetap block text-xs text-muted">NIK {{ $baris->cavet->nik }}</span>
                        </td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->npv_tampil }}</td>
                        <td class="whitespace-nowrap">{{ $labelJenis[$baris->golongan->jenisVeteran->kode] ?? $baris->golongan->jenisVeteran->nama }}</td>
                        <td class="whitespace-nowrap">{{ $baris->golongan->nama }}</td>
                        <td>{{ $baris->cavet->provinsi->nama }}</td>
                        <td>{{ $baris->cavet->satuan->nama }}</td>
                        <td>
                            <x-status-badge :label="$baris->hidup ? 'Hidup' : 'Meninggal'" :nada="$baris->hidup ? 'berhasil' : 'slate'" />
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
