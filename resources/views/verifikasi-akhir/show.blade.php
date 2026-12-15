{{--
    Verifikasi akhir Admin Pusat (FR-012): ringkasan dan dokumen baca saja, lalu satu keputusan.
    Tidak ada tombol kembalikan karena Pusat tidak mengembalikan berkas (BR-05).
--}}
<x-layouts.app :judul="'Verifikasi akhir '.$cavet->nama">
    <x-page-header :judul="$cavet->nama" :keterangan="'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('verifikasi-akhir.index') }}" class="text-primary hover:underline">Verifikasi akhir</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-tag :status="$cavet->status->kode" /></x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('cavet.show', [$cavet, 'tab' => 'riwayat'])">Lihat riwayat</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="grid gap-4 xl:grid-cols-[1fr_380px]">
        @include('cavet._ringkasan')

        <section aria-labelledby="judul-keputusan" class="h-fit kartu p-4 xl:sticky xl:top-6">
            <h2 id="judul-keputusan" class="text-base font-semibold">Keputusan</h2>

            @error('status')
                <div role="alert" class="mt-4 rounded-md border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                    <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Keputusan belum tersimpan.</p>
                    <p class="mt-1">{{ $message }}</p>
                </div>
            @enderror

            <p class="mt-4 text-sm">Setelah verifikasi akhir, berkas menunggu sidang penetapan dan hasilnya dicatat di menu Penetapan.</p>
            <p class="mt-1 text-sm text-muted-foreground">Pusat tidak mengembalikan berkas. Berkas yang gugur di sidang ditetapkan Tidak memenuhi syarat.</p>

            <div class="mt-4">
                <x-button data-buka-dialog="dialog-selesai">Selesaikan verifikasi akhir</x-button>
            </div>
        </section>
    </div>

    <x-dialog id="dialog-selesai" judul="Selesaikan verifikasi akhir">
        <form id="form-selesai" method="post" action="{{ route('verifikasi-akhir.selesai', $cavet) }}" data-kirim-sekali>
            @csrf
            <p class="text-sm">Berkas <strong>{{ $cavet->nama }}</strong> akan berstatus <strong>Menunggu penetapan</strong>.</p>
        </form>
        <x-slot:kaki>
            <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
            <x-button type="submit" form="form-selesai" data-teks-proses="Menyimpan">Selesaikan verifikasi akhir</x-button>
        </x-slot:kaki>
    </x-dialog>
</x-layouts.app>
