{{--
    Layar verifikasi (DESIGN.md, layar verifikasi): atas ringkasan data dan dokumen (baca saja),
    bawah panel keputusan. Teruskan dan Tolak aktif setelah centang tanda tangan atasan.
    Setiap aksi membuka dialog konfirmasi. Transisi yang sah diperiksa ulang di CavetService.
    Variabel: $cavet, $tingkat (KodePeran), $kekurangan, $jenisDokumen.
--}}
<x-layouts.app :judul="'Verifikasi '.$cavet->nama">
    @php
        $S = App\Enums\KodeStatusCavet::class;
        $tp1 = $tingkat === App\Enums\KodePeran::TP1;
        $status = $cavet->status->kode;
        $diAntrean = in_array($status, [$S::DRAFT, $S::DIAJUKAN_KE_TP1], true);
        $tujuanTeruskan = $tp1 ? 'Pusat' : 'TP-I';
        $galatKeputusan = collect(['status', 'kelengkapan', 'ttd_atasan', 'berkas_fv7'])
            ->flatMap(fn ($kunci) => $errors->get($kunci));
        $kelasIsian = fn (string $nama) => 'block w-full rounded-md border bg-card px-3 text-sm text-foreground '
            .($errors->has($nama) ? 'border-destructive' : 'border-input');
        // Dialog yang gagal divalidasi dibuka lagi agar catatan yang sudah diketik tidak hilang.
        $dialogTerakhir = old('_dialog');
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('verifikasi.index') }}" class="text-primary hover:underline">Penelitian dan penyaringan (litring)</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-tag :status="$status" /></x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('cavet.show', [$cavet, 'tab' => 'riwayat'])">Lihat riwayat</x-button>
        </x-slot:aksi>
    </x-page-header>

    @include('cavet._penolakan')

    <div class="grid gap-4 xl:grid-cols-[1fr_380px]">
        @include('cavet._ringkasan')

        <section aria-labelledby="judul-keputusan" class="h-fit kartu p-4 xl:sticky xl:top-6">
            <h2 id="judul-keputusan" class="text-base font-semibold">Keputusan</h2>

            @if ($galatKeputusan->isNotEmpty())
                <div role="alert" class="mt-4 rounded-md border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                    <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Keputusan belum tersimpan.</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($galatKeputusan as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($diAntrean)
                {{-- Kekurangan isian atau dokumen wajib membuat Teruskan nonaktif (FR-006). --}}
                @if ($kekurangan !== [])
                    <div class="mt-4 rounded-md bg-status-peringatan p-3 text-sm text-status-peringatan-foreground">
                        <p class="font-semibold">Belum dapat diteruskan ke {{ $tujuanTeruskan }}:</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-5">
                            @foreach ($kekurangan as $butir)
                                <li>{{ $butir }}</li>
                            @endforeach
                        </ul>
                        @can('update', $cavet)
                            <p class="mt-2"><x-button varian="tautan" :href="route('cavet.edit', $cavet)">Lengkapi data</x-button>
                                atau unggah dokumen di <x-button varian="tautan" :href="route('cavet.show', [$cavet, 'tab' => 'dokumen'])">tab Dokumen</x-button>.</p>
                        @endcan
                    </div>
                @endif

                {{-- Checklist tanda tangan atasan (A-10). TODO validasi: Q-15 --}}
                <label class="mt-4 flex items-start gap-3 rounded-md border border-input p-3 text-sm">
                    <input type="checkbox" id="ttd-atasan" data-ttd-atasan class="mt-0.5 size-5 shrink-0 accent-primary"
                           aria-describedby="ttd-atasan-bantuan">
                    <span>
                        <span class="font-semibold">Tanda tangan atasan pada berkas fisik sudah ada</span>
                        <span id="ttd-atasan-bantuan" class="mt-0.5 block text-muted-foreground">Tombol keputusan aktif setelah kotak ini dicentang.</span>
                    </span>
                </label>

                <div class="mt-4 flex flex-col gap-3">
                    <x-button data-buka-dialog="dialog-teruskan" data-perlu-ttd disabled
                              :data-terkunci="$kekurangan !== [] ? '' : null">Teruskan ke {{ $tujuanTeruskan }}</x-button>
                    <x-button varian="bahaya" data-buka-dialog="dialog-tolak" data-perlu-ttd disabled>Tolak berkas</x-button>
                </div>
            @endif
        </section>
    </div>

    {{-- Dialog konfirmasi. Nilai centang disalin ke input tersembunyi oleh resources/js/app.js. --}}
    @if ($diAntrean)
        <x-dialog id="dialog-teruskan" judul="Teruskan ke {{ $tujuanTeruskan }}" :data-buka-otomatis="$dialogTerakhir === 'teruskan' ? '' : null">
            <form id="form-teruskan" method="post" action="{{ route('verifikasi.teruskan', $cavet) }}" enctype="multipart/form-data" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="teruskan">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                <p class="text-sm">
                    Berkas <strong>{{ $cavet->nama }}</strong> akan berstatus
                    <strong>{{ $tp1 ? 'Diteruskan ke Pusat' : 'Diajukan ke TP-I' }}</strong> dan keluar dari antrean Anda.
                </p>
                @if ($tp1)
                    {{-- FV-7 diunggah TP-I saat meneruskan ke Pusat. TODO validasi: Q-14 --}}
                    <div class="mt-4">
                        <x-field label="Berita acara litring (FV-7)" name="berkas_fv7" wajib
                                 bantuan="PDF, JPG, atau PNG. Paling besar {{ config('sisdavet.dokumen_maks_kb') / 1024 }} MB.">
                            <input id="berkas_fv7" name="berkas_fv7" type="file" required
                                   accept="{{ collect(config('sisdavet.dokumen_tipe'))->map(fn ($t) => '.'.$t)->implode(',') }}"
                                   class="{{ $kelasIsian('berkas_fv7') }} p-2 file:mr-3 file:rounded-md file:border-0 file:bg-accent file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-primary"
                                   aria-describedby="berkas_fv7-bantuan @error('berkas_fv7') berkas_fv7-galat @enderror" @error('berkas_fv7') aria-invalid="true" @enderror>
                        </x-field>
                    </div>
                @endif
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-teruskan" data-teks-proses="Meneruskan">Teruskan ke {{ $tujuanTeruskan }}</x-button>
            </x-slot:kaki>
        </x-dialog>

        <x-dialog id="dialog-tolak" judul="Tolak berkas" :data-buka-otomatis="$dialogTerakhir === 'tolak' ? '' : null">
            <form id="form-tolak" method="post" action="{{ route('verifikasi.tolak', $cavet) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="tolak">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                <p class="rounded-md bg-status-tolak p-3 text-sm text-destructive">
                    Berkas yang ditolak tidak dapat diubah. Setelah dibenahi, TP-II mengajukannya kembali sebagai cavet baru dengan NIK yang sama.
                </p>
                <div class="mt-4">
                    <x-field label="Catatan penolakan" name="catatan" id="catatan-tolak" wajib bantuan="Sebutkan alasan penolakan dan bagian yang perlu dibenahi.">
                        <textarea id="catatan-tolak" name="catatan" rows="4" maxlength="2000" required class="{{ $kelasIsian('catatan') }} py-2"
                                  aria-describedby="catatan-tolak-bantuan @error('catatan') catatan-tolak-galat @enderror" @error('catatan') aria-invalid="true" @enderror>{{ $dialogTerakhir === 'tolak' ? old('catatan') : '' }}</textarea>
                    </x-field>
                </div>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button varian="bahaya" type="submit" form="form-tolak" data-teks-proses="Menolak">Tolak berkas</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif
</x-layouts.app>
