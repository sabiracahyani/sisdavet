{{--
    Antrean verifikasi berkas (FR-009). TP-II: DRAFT di satuannya. TP-I: DIAJUKAN_KE_TP1 dari TP-II di bawahnya.
    Cavet DIKEMBALIKAN ikut tampil untuk ajukan ulang atau tolak setelah lewat batas.
--}}
<x-layouts.app judul="Verifikasi berkas">
    @php
        $tp1 = auth()->user()->punyaPeran(App\Enums\KodePeran::TP1);
        $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink';
    @endphp

    <x-page-header judul="Verifikasi berkas"
                   :keterangan="$tp1
                       ? 'Cavet yang diajukan TP-II di bawah satuan Anda, dan cavet yang sedang diperbaiki.'
                       : 'Cavet draft yang siap diperiksa, dan cavet yang sedang diperbaiki.'" />

    <form method="get" action="{{ route('verifikasi.index') }}" role="search" aria-label="Cari di antrean verifikasi"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
        <div class="min-w-56 flex-1 space-y-1">
            <label for="cari" class="block text-sm font-semibold">Cari nama atau NIK</label>
            <input id="cari" name="cari" type="search" value="{{ $cari }}" class="{{ $kelasIsian }}">
        </div>
        <div class="flex gap-3">
            <x-button varian="sekunder" type="submit">Cari</x-button>
            @if ($cari !== '')
                <x-button varian="tautan" :href="route('verifikasi.index')">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($cavet->isEmpty())
        <div class="rounded-card border border-line bg-surface p-6">
            @if ($cari !== '')
                <p class="font-semibold">Tidak ada berkas di antrean yang cocok dengan "{{ $cari }}".</p>
                <p class="mt-1 text-sm text-muted">Periksa ejaan atau pilih Reset untuk menampilkan seluruh antrean.</p>
            @elseif ($tp1)
                <p class="font-semibold">Tidak ada berkas yang menunggu verifikasi TP-I.</p>
                <p class="mt-1 text-sm text-muted">Berkas tampil di sini setelah TP-II di bawah satuan Anda meneruskannya.</p>
            @else
                <p class="font-semibold">Tidak ada berkas yang menunggu verifikasi.</p>
                <p class="mt-1 text-sm text-muted">Cavet berstatus draft di satuan Anda akan tampil di sini.</p>
            @endif
        </div>
    @else
        <x-table keterangan="Antrean verifikasi berkas, urut dari yang paling lama menunggu">
            <thead>
                <tr>
                    <th scope="col">Nama</th>
                    <th scope="col">NIK</th>
                    <th scope="col">Satuan</th>
                    <th scope="col">Status</th>
                    <th scope="col">Batas perbaikan</th>
                    <th scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cavet as $baris)
                    @php $batas = $baris->status->kode === App\Enums\KodeStatusCavet::DIKEMBALIKAN ? $baris->riwayatTerakhir?->batas_perbaikan : null; @endphp
                    <tr>
                        <td class="font-semibold">{{ $baris->nama }}</td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->nik }}</td>
                        <td>{{ $baris->satuan->nama }}</td>
                        <td><x-status-badge :status="$baris->status->kode" /></td>
                        <td class="whitespace-nowrap">
                            @if ($batas)
                                <div class="flex flex-col items-start gap-1">
                                    <span>{{ $batas->translatedFormat('j M Y') }}</span>
                                    <x-sisa-hari :batas="$batas" />
                                </div>
                            @else
                                <span class="text-muted">Tidak ada</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <x-button varian="tautan" :href="route('verifikasi.show', $baris)">
                                {{ $batas ? 'Tindak lanjuti' : 'Verifikasi' }}<span class="sr-only"> {{ $baris->nama }}</span>
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>

        {{ $cavet->links('pagination.sisdavet') }}
    @endif
</x-layouts.app>
