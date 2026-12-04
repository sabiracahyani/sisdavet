{{-- Data veteran baca saja (FR-015). Pencarian NPV atau NIK, cakupan mengikuti satuan pendaftar. --}}
<x-layouts.app judul="Data veteran">
    @php
        $pengguna = auth()->user();
        $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink';
    @endphp

    <x-page-header judul="Data veteran"
                   :keterangan="$pengguna->satuanTerjangkauIds() === null ? 'Seluruh veteran hasil penetapan MS.' : 'Veteran hasil penetapan MS dari satuan dalam cakupan Anda.'" />

    <form method="get" action="{{ route('veteran.index') }}" role="search" aria-label="Cari veteran"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
        <div class="min-w-56 flex-1 space-y-1">
            <label for="cari" class="block text-sm font-semibold">Cari NPV atau NIK</label>
            <p id="cari-bantuan" class="text-xs text-muted">NPV boleh diketik dengan titik (format XX.XXX.XXX) atau tanpa titik.</p>
            <input id="cari" name="cari" type="search" value="{{ $cari }}" inputmode="numeric" aria-describedby="cari-bantuan" class="{{ $kelasIsian }} angka-tetap">
        </div>
        <div class="flex gap-3">
            <x-button varian="sekunder" type="submit">Cari</x-button>
            @if ($cari !== '')
                <x-button varian="tautan" :href="route('veteran.index')">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($veteran->isEmpty())
        <div class="rounded-card border border-line bg-surface p-6">
            @if ($cari !== '')
                <p class="font-semibold">Tidak ada veteran dengan NPV atau NIK "{{ $cari }}".</p>
                <p class="mt-1 text-sm text-muted">Periksa angka yang diketik atau pilih Reset untuk menampilkan semua veteran.</p>
            @else
                <p class="font-semibold">Belum ada data veteran dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted">Data veteran terbit otomatis saat Admin Pusat menetapkan cavet Memenuhi syarat.</p>
            @endif
        </div>
    @else
        <x-table keterangan="Daftar veteran">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NPV</th>
                    <th scope="col">NIK</th>
                    <th scope="col">Golongan</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($veteran as $baris)
                    <tr>
                        <td class="font-semibold">{{ $baris->cavet->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->npv_tampil }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->cavet->nik }}</td>
                        <td class="whitespace-nowrap">{{ $baris->golongan->nama }} ({{ $baris->golongan->jenisVeteran->kode }})</td>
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
