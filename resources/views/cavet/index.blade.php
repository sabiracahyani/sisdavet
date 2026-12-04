<x-layouts.app judul="Data cavet">
    @php
        $pengguna = auth()->user();
        $kelasIsian = 'block h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink';
    @endphp

    <x-page-header judul="Data cavet"
                   :keterangan="$pengguna->satuanTerjangkauIds() === null ? 'Seluruh cavet di semua satuan.' : 'Cavet dalam cakupan satuan Anda.'">
        @can('create', App\Models\Cavet::class)
            <x-slot:aksi>
                <x-button :href="route('cavet.create')">Tambah cavet</x-button>
            </x-slot:aksi>
        @endcan
    </x-page-header>

    {{-- Bilah pencarian dan filter. Dikirim lewat GET agar alamat bisa disimpan dan dibagikan. --}}
    <form method="get" action="{{ route('cavet.index') }}" role="search" aria-label="Cari cavet"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
        <div class="min-w-56 flex-1 space-y-1">
            <label for="cari" class="block text-sm font-semibold">Cari nama atau NIK</label>
            <input id="cari" name="cari" type="search" value="{{ $cari }}" class="{{ $kelasIsian }} w-full">
        </div>
        <div class="space-y-1">
            <label for="status" class="block text-sm font-semibold">Status</label>
            <select id="status" name="status" class="{{ $kelasIsian }}">
                <option value="">Semua status</option>
                @foreach (App\Enums\KodeStatusCavet::cases() as $kode)
                    <option value="{{ $kode->value }}" @selected($statusDipilih === $kode)>{{ $kode->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="space-y-1">
            <label for="per_halaman" class="block text-sm font-semibold">Baris per halaman</label>
            <select id="per_halaman" name="per_halaman" class="{{ $kelasIsian }}">
                @foreach (config('sisdavet.per_halaman') as $jumlah)
                    <option value="{{ $jumlah }}" @selected($perHalaman === $jumlah)>{{ $jumlah }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-3">
            <x-button varian="sekunder" type="submit">Terapkan</x-button>
            @if ($adaFilter)
                <x-button varian="tautan" :href="route('cavet.index')">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($cavet->isEmpty())
        <div class="rounded-card border border-line bg-surface p-6">
            @if ($adaFilter)
                <p class="font-semibold">
                    Tidak ada cavet yang cocok{{ $cari !== '' ? ' dengan "'.$cari.'"' : '' }}{{ $statusDipilih ? ' berstatus '.$statusDipilih->label() : '' }}.
                </p>
                <p class="mt-1 text-sm text-muted">Periksa ejaan atau pilih Reset untuk menampilkan semua cavet.</p>
            @elseif ($pengguna->can('create', App\Models\Cavet::class))
                <p class="font-semibold">Belum ada cavet di satuan ini.</p>
                <p class="mt-1 text-sm text-muted">Pilih Tambah cavet untuk memulai.</p>
            @else
                <p class="font-semibold">Belum ada cavet dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted">Cavet tampil di sini setelah TP-II di bawah satuan Anda mendaftarkannya.</p>
            @endif
        </div>
    @else
        <x-table keterangan="Daftar cavet">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NIK</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cavet as $baris)
                    <tr>
                        <td class="font-semibold">{{ $baris->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                        <td>{{ $baris->satuan->nama }}</td>
                        <td>
                            {{-- Cavet DIKEMBALIKAN dan DITOLAK tampil beserta catatannya (FR-010, FR-011). --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-badge :status="$baris->status->kode" />
                                @if ($baris->status->kode === App\Enums\KodeStatusCavet::DIKEMBALIKAN)
                                    <x-sisa-hari :batas="$baris->riwayatTerakhir?->batas_perbaikan" />
                                @endif
                            </div>
                            @if (in_array($baris->status->kode, [App\Enums\KodeStatusCavet::DIKEMBALIKAN, App\Enums\KodeStatusCavet::DITOLAK], true) && $baris->riwayatTerakhir?->catatan)
                                <p class="mt-1 max-w-xs truncate text-xs text-muted" title="{{ $baris->riwayatTerakhir->catatan }}">
                                    Catatan: {{ $baris->riwayatTerakhir->catatan }}
                                </p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex gap-4">
                                <x-button varian="tautan" :href="route('cavet.show', $baris)">
                                    Lihat<span class="sr-only"> {{ $baris->nama }}</span>
                                </x-button>
                                @can('update', $baris)
                                    <x-button varian="tautan" :href="route('cavet.edit', $baris)">
                                        Ubah<span class="sr-only"> {{ $baris->nama }}</span>
                                    </x-button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $cavet->links('pagination.sisdavet') }}
    @endif
</x-layouts.app>
