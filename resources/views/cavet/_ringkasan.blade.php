{{--
    Ringkasan data cavet dan dokumen scan (baca saja) untuk layar verifikasi, verifikasi akhir, dan penetapan.
    Variabel: $cavet dengan relasi satuan, kategori, provinsi, usulGolongan.jenisVeteran, dokumen, serta $jenisDokumen.
--}}
<div class="min-w-0 space-y-6">
    <section aria-labelledby="judul-ringkasan" class="rounded-card border border-line bg-surface p-4 md:p-6">
        <h2 id="judul-ringkasan" class="text-xl font-semibold">Ringkasan data</h2>
        <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
            @foreach ([
                'Tempat dan tanggal lahir' => $cavet->tempat_lahir.', '.$cavet->tanggal_lahir->translatedFormat('j F Y'),
                'Jenis kelamin' => $cavet->jenis_kelamin->label(),
                'Kategori pemohon' => $cavet->kategori->nama,
                'Provinsi domisili' => $cavet->provinsi->nama,
                'Usul golongan' => $cavet->usulGolongan ? $cavet->usulGolongan->nama.' ('.$cavet->usulGolongan->jenisVeteran->kode.')' : null,
                'Satuan pendaftar' => $cavet->satuan->nama,
            ] as $label => $nilai)
                <div>
                    <dt class="text-sm text-muted">{{ $label }}</dt>
                    <dd @class(['mt-0.5', 'text-muted' => $nilai === null])>{{ $nilai ?? 'Belum diisi' }}</dd>
                </div>
            @endforeach
            <div class="md:col-span-2">
                <dt class="text-sm text-muted">Riwayat perjuangan</dt>
                <dd @class(['mt-0.5 whitespace-pre-line', 'text-muted' => blank($cavet->riwayat_perjuangan)])>{{ filled($cavet->riwayat_perjuangan) ? $cavet->riwayat_perjuangan : 'Belum diisi' }}</dd>
            </div>
        </dl>
        <p class="mt-4">
            <x-button varian="tautan" :href="route('cavet.show', $cavet)">Lihat data lengkap</x-button>
        </p>
    </section>

    <section aria-labelledby="judul-dokumen" class="space-y-3">
        <h2 id="judul-dokumen" class="text-xl font-semibold">Dokumen scan</h2>
        @include('cavet._tabel-dokumen')
    </section>
</div>
