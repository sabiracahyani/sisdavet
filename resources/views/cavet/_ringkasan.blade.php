{{--
    Ringkasan data cavet dan dokumen scan (baca saja) untuk layar verifikasi, verifikasi akhir, dan penetapan.
    Variabel: $cavet dengan relasi satuan, kategori, provinsi, usulGolongan.jenisVeteran, dokumen, serta $jenisDokumen.
--}}
<div class="min-w-0 space-y-4">
    <section aria-labelledby="judul-ringkasan" class="kartu p-4">
        <h2 id="judul-ringkasan" class="text-base font-semibold">Ringkasan data</h2>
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
                    <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                    <dd @class(['mt-0.5', 'text-muted-foreground' => $nilai === null])>{{ $nilai ?? 'Belum diisi' }}</dd>
                </div>
            @endforeach
            <div class="md:col-span-2">
                <dt class="text-sm text-muted-foreground">Riwayat perjuangan</dt>
                <dd @class(['mt-0.5 whitespace-pre-line', 'text-muted-foreground' => blank($cavet->riwayat_perjuangan)])>{{ filled($cavet->riwayat_perjuangan) ? $cavet->riwayat_perjuangan : 'Belum diisi' }}</dd>
            </div>
        </dl>
        <p class="mt-4">
            <x-button varian="tautan" :href="route('cavet.show', $cavet)">Lihat data lengkap</x-button>
        </p>
    </section>

    <section aria-labelledby="judul-dokumen" class="space-y-3">
        <h2 id="judul-dokumen" class="text-base font-semibold">Dokumen scan</h2>
        @include('cavet._tabel-dokumen')
    </section>
</div>
