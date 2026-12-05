{{--
    Detail veteran baca saja (FR-015, BR-20). Data diri diambil dari cavet asal, veteran tidak menyalinnya.
    Tidak ada tombol ubah atau hapus.
--}}
<x-layouts.app :judul="$veteran->cavet->nama">
    @php
        $cavet = $veteran->cavet;
        $penetapan = $cavet->penetapan;
        $disetujui = $veteran->pengajuanAhliWaris->first(fn ($p) => $p->status->kode === App\Enums\KodeStatusPengajuan::DISETUJUI);
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'Veteran '.$veteran->golongan->jenisVeteran->nama">
        <x-slot:remah>
            <a href="{{ route('veteran.index') }}" class="text-brand-900 hover:underline">Data veteran</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:aksi>
            @can('create', [App\Models\PengajuanAhliWaris::class, $veteran])
                <x-button :href="route('ahli-waris.create', ['veteran' => $veteran->id])">Ajukan ahli waris</x-button>
            @endcan
            <x-button varian="sekunder" :href="route('cavet.show', $cavet)">Lihat berkas cavet asal</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="space-y-6">
        <section aria-labelledby="judul-npv" class="rounded-card border border-line bg-surface p-4 md:p-6">
            <h2 id="judul-npv" class="text-xl font-semibold">Nomor Pokok Veteran</h2>
            <p class="angka-tetap mt-2 text-3xl font-semibold text-brand-900">{{ $veteran->npv_tampil }}</p>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-sm text-muted">Golongan</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->nama }} ({{ $veteran->golongan->jenisVeteran->kode }})</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted">Jenis veteran</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->jenisVeteran->nama }}</dd>
                </div>
                {{-- Status hidup ditulis sebagai rincian, bukan lencana di samping nama. --}}
                <div>
                    <dt class="text-sm text-muted">Status</dt>
                    <dd class="mt-0.5 font-semibold">{{ $veteran->hidup ? 'Hidup' : 'Meninggal' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted">Tanggal meninggal</dt>
                    <dd @class(['mt-0.5', 'text-muted' => ! $veteran->tanggal_meninggal])>{{ $veteran->tanggal_meninggal?->translatedFormat('j F Y') ?? 'Tidak ada' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="judul-diri" class="rounded-card border border-line bg-surface p-4 md:p-6">
            <h2 id="judul-diri" class="text-xl font-semibold">Data diri</h2>
            <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
                @foreach ([
                    'NIK' => $cavet->nik,
                    'Tempat dan tanggal lahir' => $cavet->tempat_lahir.', '.$cavet->tanggal_lahir->translatedFormat('j F Y'),
                    'Jenis kelamin' => $cavet->jenis_kelamin->label(),
                    'Kategori' => $cavet->kategori->nama,
                    'Provinsi domisili' => $cavet->provinsi->nama,
                    'Satuan pendaftar' => $cavet->satuan->nama,
                ] as $label => $nilai)
                    <div>
                        <dt class="text-sm text-muted">{{ $label }}</dt>
                        <dd @class(['mt-0.5', 'angka-tetap' => $label === 'NIK'])>{{ $nilai }}</dd>
                    </div>
                @endforeach
                <div class="md:col-span-2">
                    <dt class="text-sm text-muted">Alamat</dt>
                    <dd class="mt-0.5 whitespace-pre-line">{{ $cavet->alamat }}</dd>
                </div>
            </dl>
        </section>

        @if ($penetapan)
            <section aria-labelledby="judul-penetapan" class="rounded-card border border-line bg-surface p-4 md:p-6">
                <h2 id="judul-penetapan" class="text-xl font-semibold">Penetapan</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-3">
                    <div>
                        <dt class="text-sm text-muted">Tanggal sidang</dt>
                        <dd class="mt-0.5">{{ $penetapan->tanggal_sidang->translatedFormat('j F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">Nomor berita acara</dt>
                        <dd class="mt-0.5">{{ $penetapan->nomor_berita_acara }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted">Dicatat oleh</dt>
                        <dd class="mt-0.5">{{ $penetapan->pengguna->nama }}, {{ $penetapan->created_at->translatedFormat('j F Y') }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        {{-- Ahli waris tercatat berasal dari pengajuan yang DISETUJUI Admin Pusat (FR-020). --}}
        <section aria-labelledby="judul-ahli-waris" class="space-y-4">
            <h2 id="judul-ahli-waris" class="text-xl font-semibold">Ahli waris</h2>

            @if ($disetujui)
                <x-table keterangan="Ahli waris tercatat untuk veteran {{ $cavet->nama }}">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIK</th>
                            <th scope="col">Hubungan</th>
                            <th scope="col">Tanggal lahir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($disetujui->detail as $detail)
                            <tr>
                                <td class="font-semibold">{{ $detail->ahliWaris->nama }}</td>
                                <td class="angka-tetap whitespace-nowrap">{{ $detail->ahliWaris->nik }}</td>
                                <td>{{ $detail->hubunganKeluarga->nama }}</td>
                                <td class="whitespace-nowrap">{{ $detail->ahliWaris->tanggal_lahir->translatedFormat('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @else
                <div class="rounded-card border border-line bg-surface p-6">
                    <p class="font-semibold">Belum ada ahli waris tercatat.</p>
                    <p class="mt-1 text-sm text-muted">Ahli waris tercatat setelah pengajuan ahli waris disetujui Admin Pusat.</p>
                </div>
            @endif

            @if ($veteran->pengajuanAhliWaris->isNotEmpty())
                <x-table keterangan="Pengajuan ahli waris untuk veteran {{ $cavet->nama }}">
                    <thead>
                        <tr>
                            <th scope="col">Dibuat</th>
                            <th scope="col">Jumlah ahli waris</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($veteran->pengajuanAhliWaris as $p)
                            <tr>
                                <td class="whitespace-nowrap">{{ $p->created_at->translatedFormat('j M Y') }}</td>
                                <td>{{ $p->detail->count() }}</td>
                                <td><x-status-badge :status="$p->status->kode" /></td>
                                <td class="whitespace-nowrap">
                                    <x-button varian="tautan" :href="route('ahli-waris.show', $p)">
                                        Lihat pengajuan<span class="sr-only"> tanggal {{ $p->created_at->translatedFormat('j M Y') }}</span>
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </section>
    </div>
</x-layouts.app>
