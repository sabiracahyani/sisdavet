{{--
    Antrean pengajuan ahli waris (FR-019, FR-020). Dipakai antrean verifikasi TP-II dan TP-I serta antrean penetapan Pusat.
    Keputusan diambil di layar detail pengajuan.
    Variabel: $pengajuan (paginator), $ringkasan (jumlah per hasil dalam cakupan), $cari, $judul, $keterangan, $ruteIndex, $kosongJudul, $kosongKeterangan.
--}}
<x-layouts.app :judul="$judul">
    @php
        $kelasIsian = 'block w-full h-11 md:h-10 px-3 rounded-control border border-line-strong bg-surface text-base md:text-sm text-ink';
    @endphp

    <x-page-header :judul="$judul" :keterangan="$keterangan">
        @can('create', App\Models\PengajuanAhliWaris::class)
            <x-slot:aksi>
                <x-button :href="route('ahli-waris.create')">Ajukan ahli waris</x-button>
            </x-slot:aksi>
        @endcan
    </x-page-header>

    {{-- Ringkasan seluruh pengajuan dalam cakupan, bukan hanya isi antrean di bawahnya. --}}
    <section aria-labelledby="judul-ringkasan-pengajuan" class="mb-6">
        <h2 id="judul-ringkasan-pengajuan" class="sr-only">Ringkasan pengajuan ahli waris</h2>
        <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                'total' => 'Total pengajuan',
                'proses' => 'Dalam proses',
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
            ] as $kunci => $label)
                <div class="rounded-card border {{ $kunci === 'total' ? 'border-brand-900' : 'border-line' }} bg-surface p-4">
                    <dt class="text-sm font-semibold">{{ $label }}</dt>
                    <dd class="mt-1 text-[30px] leading-tight font-semibold tabular-nums {{ $kunci === 'total' ? 'text-brand-900' : '' }}">{{ number_format($ringkasan[$kunci], 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="mt-2 text-xs text-muted">
            Seluruh pengajuan ahli waris {{ auth()->user()->satuanTerjangkauIds() === null ? 'di semua satuan' : 'dari satuan dalam cakupan Anda' }}.
            Dalam proses mencakup draft, yang sedang diverifikasi, dan yang dikembalikan untuk perbaikan.
        </p>
    </section>

    <form method="get" action="{{ route($ruteIndex) }}" role="search" aria-label="Cari di antrean"
          class="mb-4 flex flex-wrap items-end gap-3 rounded-card border border-line bg-surface p-4">
        <div class="min-w-56 flex-1 space-y-1">
            <label for="cari" class="block text-sm font-semibold">Cari nama veteran, NIK, atau NPV</label>
            <input id="cari" name="cari" type="search" value="{{ $cari }}" class="{{ $kelasIsian }}">
        </div>
        <div class="flex gap-3">
            <x-button varian="sekunder" type="submit">Cari</x-button>
            @if ($cari !== '')
                <x-button varian="tautan" :href="route($ruteIndex)">Reset</x-button>
            @endif
        </div>
    </form>

    @if ($pengajuan->isEmpty())
        <div class="rounded-card border border-line bg-surface p-6">
            @if ($cari !== '')
                <p class="font-semibold">Tidak ada pengajuan di antrean yang cocok dengan "{{ $cari }}".</p>
                <p class="mt-1 text-sm text-muted">Periksa ejaan atau pilih Reset untuk menampilkan seluruh antrean.</p>
            @else
                <p class="font-semibold">{{ $kosongJudul }}</p>
                <p class="mt-1 text-sm text-muted">{{ $kosongKeterangan }}</p>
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
                            <span class="angka-tetap block text-xs text-muted">NIK {{ $cavet->nik }}</span>
                        </td>
                        <td class="angka-tetap whitespace-nowrap">{{ $baris->veteran->npv_tampil }}</td>
                        <td>{{ $cavet->satuan->nama }}</td>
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
