{{--
    Detail veteran baca saja (FR-015, BR-20). Data diri diambil dari cavet asal, veteran tidak menyalinnya.
    Tidak ada tombol ubah atau hapus.
--}}
<x-layouts.app :judul="$veteran->cavet->nama">
    @php
        $cavet = $veteran->cavet;
        $penetapan = $cavet->penetapan;
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'Veteran '.$veteran->golongan->jenisVeteran->nama">
        <x-slot:remah>
            <a href="{{ route('veteran.index') }}" class="text-brand-900 hover:underline">Data veteran</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana>
            <x-status-badge :label="$veteran->hidup ? 'Hidup' : 'Meninggal'" :nada="$veteran->hidup ? 'berhasil' : 'slate'" />
        </x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('cavet.show', $cavet)">Lihat berkas cavet asal</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="space-y-6">
        <section aria-labelledby="judul-npv" class="rounded-card border border-line bg-surface p-4 md:p-6">
            <h2 id="judul-npv" class="text-xl font-semibold">Nomor Pokok Veteran</h2>
            <p class="angka-tetap mt-2 text-3xl font-semibold text-brand-900">{{ $veteran->npv_tampil }}</p>
            <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-3">
                <div>
                    <dt class="text-sm text-muted">Golongan</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->nama }} ({{ $veteran->golongan->jenisVeteran->kode }})</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted">Jenis veteran</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->jenisVeteran->nama }}</dd>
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
    </div>
</x-layouts.app>
