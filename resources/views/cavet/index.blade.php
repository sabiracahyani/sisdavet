<x-layouts.app judul="Data cavet">
    @php $pengguna = auth()->user(); @endphp

    <x-page-header judul="Data cavet"
                   :keterangan="$pengguna->satuanTerjangkauIds() === null ? 'Seluruh cavet di semua satuan.' : 'Cavet dalam cakupan satuan Anda.'">
        @can('create', App\Models\Cavet::class)
            <x-slot:aksi>
                <x-button :href="route('cavet.create')">Tambah cavet</x-button>
            </x-slot:aksi>
        @endcan
    </x-page-header>

    @php
        $chip = array_values(array_filter([
            $cari !== '' ? ['label' => 'Kata kunci: '.$cari, 'hapus' => request()->fullUrlWithoutQuery(['cari', 'page'])] : null,
            $statusDipilih ? ['label' => 'Status: '.$statusDipilih->label(), 'hapus' => request()->fullUrlWithoutQuery(['status', 'page'])] : null,
        ]));
    @endphp

    <x-toolbar :action="route('cavet.index')" :cari="$cari" label-cari="Cari nama atau NIK" :chip="$chip">
        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="h-11 md:h-9 rounded-md border border-input bg-card px-3 text-sm text-foreground">
            <option value="">Semua status</option>
            @foreach (App\Enums\KodeStatusCavet::cases() as $kode)
                <option value="{{ $kode->value }}" @selected($statusDipilih === $kode)>{{ $kode->label() }}</option>
            @endforeach
        </select>
    </x-toolbar>

    @if ($cavet->isEmpty())
        <div class="kartu p-4">
            @if ($adaFilter)
                <p class="font-semibold">
                    Tidak ada cavet yang cocok{{ $cari !== '' ? ' dengan "'.$cari.'"' : '' }}{{ $statusDipilih ? ' berstatus '.$statusDipilih->label() : '' }}.
                </p>
                <p class="mt-1 text-sm text-muted-foreground">Periksa ejaan atau pilih Atur ulang untuk menampilkan semua cavet.</p>
            @elseif ($pengguna->can('create', App\Models\Cavet::class))
                <p class="font-semibold">Belum ada cavet di satuan ini.</p>
                <p class="mt-1 text-sm text-muted-foreground">Pilih Tambah cavet untuk memulai.</p>
            @else
                <p class="font-semibold">Belum ada cavet dalam cakupan Anda.</p>
                <p class="mt-1 text-sm text-muted-foreground">Cavet tampil di sini setelah TP-II di bawah satuan Anda mendaftarkannya.</p>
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
                        <td class="font-medium">{{ $baris->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                        <td>{{ $baris->satuan->nama }}</td>
                        <td>
                            {{-- Cavet DIKEMBALIKAN dan DITOLAK tampil beserta catatannya (FR-010, FR-011). --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status-tag :status="$baris->status->kode" />
                                @if ($baris->status->kode === App\Enums\KodeStatusCavet::DIKEMBALIKAN)
                                    <x-sisa-hari :batas="$baris->riwayatTerakhir?->batas_perbaikan" />
                                @endif
                            </div>
                            @if (in_array($baris->status->kode, [App\Enums\KodeStatusCavet::DIKEMBALIKAN, App\Enums\KodeStatusCavet::DITOLAK], true) && $baris->riwayatTerakhir?->catatan)
                                <p class="mt-1 max-w-xs truncate text-xs text-muted-foreground" title="{{ $baris->riwayatTerakhir->catatan }}">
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
