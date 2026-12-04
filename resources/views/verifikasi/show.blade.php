{{--
    Layar verifikasi (DESIGN.md, layar verifikasi): atas ringkasan data dan dokumen (baca saja),
    bawah panel keputusan. Teruskan, Kembalikan, dan Tolak aktif setelah centang tanda tangan atasan.
    Setiap aksi membuka dialog konfirmasi. Transisi yang sah diperiksa ulang di CavetService.
    Variabel: $cavet, $tingkat (KodePeran), $kekurangan, $jenisDokumen, $batasBaru.
--}}
<x-layouts.app :judul="'Verifikasi '.$cavet->nama">
    @php
        $S = App\Enums\KodeStatusCavet::class;
        $tp1 = $tingkat === App\Enums\KodePeran::TP1;
        $status = $cavet->status->kode;
        $diAntrean = in_array($status, [$S::DRAFT, $S::DIAJUKAN_KE_TP1], true);
        $batasPerbaikan = $cavet->riwayatTerakhir?->batas_perbaikan;
        $lewatBatas = $status === $S::DIKEMBALIKAN && $batasPerbaikan && App\Support\HariKerja::lewatBatas($batasPerbaikan);
        $tujuanTeruskan = $tp1 ? 'Pusat' : 'TP-I';
        $tujuanKembali = $tp1 ? 'TP-II' : 'pemohon';
        $galatKeputusan = collect(['status', 'kelengkapan', 'ttd_atasan', 'berkas_fv7'])
            ->flatMap(fn ($kunci) => $errors->get($kunci));
        $kelasIsian = fn (string $nama) => 'block w-full rounded-control border bg-surface px-3 text-base md:text-sm text-ink '
            .($errors->has($nama) ? 'border-danger' : 'border-line-strong');
        // Dialog yang gagal divalidasi dibuka lagi agar catatan yang sudah diketik tidak hilang.
        $dialogTerakhir = old('_dialog');
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'NIK '.$cavet->nik.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route('verifikasi.index') }}" class="text-brand-900 hover:underline">Verifikasi berkas</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-badge :status="$status" /></x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('cavet.show', [$cavet, 'tab' => 'riwayat'])">Lihat riwayat</x-button>
        </x-slot:aksi>
    </x-page-header>

    @include('cavet._pengembalian')

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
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

        <section aria-labelledby="judul-keputusan" class="h-fit rounded-card border border-line bg-surface p-4 md:p-6 xl:sticky xl:top-20">
            <h2 id="judul-keputusan" class="text-xl font-semibold">Keputusan</h2>

            @if ($galatKeputusan->isNotEmpty())
                <div role="alert" class="mt-4 rounded-control border border-danger bg-bahaya-latar p-3 text-sm text-bahaya-teks">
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
                    <div class="mt-4 rounded-control bg-peringatan-latar p-3 text-sm text-peringatan-teks">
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
                <label class="mt-4 flex items-start gap-3 rounded-control border border-line-strong p-3 text-sm">
                    <input type="checkbox" id="ttd-atasan" data-ttd-atasan class="mt-0.5 size-5 shrink-0 accent-brand-900"
                           aria-describedby="ttd-atasan-bantuan">
                    <span>
                        <span class="font-semibold">Tanda tangan atasan pada berkas fisik sudah ada</span>
                        <span id="ttd-atasan-bantuan" class="mt-0.5 block text-muted">Tombol keputusan aktif setelah kotak ini dicentang.</span>
                    </span>
                </label>

                <div class="mt-4 flex flex-col gap-3">
                    <x-button data-buka-dialog="dialog-teruskan" data-perlu-ttd disabled
                              :data-terkunci="$kekurangan !== [] ? '' : null">Teruskan ke {{ $tujuanTeruskan }}</x-button>
                    <x-button varian="sekunder" data-buka-dialog="dialog-kembalikan" data-perlu-ttd disabled>Kembalikan ke {{ $tujuanKembali }}</x-button>
                    <x-button varian="bahaya" data-buka-dialog="dialog-tolak" data-perlu-ttd disabled>Tolak berkas</x-button>
                </div>
            @elseif ($status === $S::DIKEMBALIKAN)
                @if (! $lewatBatas && ! $tp1)
                    @if ($kekurangan !== [])
                        <div class="mt-4 rounded-control bg-peringatan-latar p-3 text-sm text-peringatan-teks">
                            <p class="font-semibold">Belum dapat diajukan ulang:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach ($kekurangan as $butir)
                                    <li>{{ $butir }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <p class="mt-4 text-sm">Perbaiki data atau dokumen sesuai catatan, lalu ajukan ulang ke TP-I sebelum batas perbaikan.</p>
                    <div class="mt-4 flex flex-col gap-3">
                        <x-button data-buka-dialog="dialog-ajukan-ulang" :disabled="$kekurangan !== []">Ajukan ulang ke TP-I</x-button>
                        <x-button varian="sekunder" :href="route('cavet.edit', $cavet)">Ubah data</x-button>
                        <x-button varian="sekunder" :href="route('cavet.show', [$cavet, 'tab' => 'dokumen'])">Unggah dokumen</x-button>
                    </div>
                @elseif (! $lewatBatas)
                    <p class="mt-4 text-sm">Menunggu perbaikan dari TP-II sampai {{ $batasPerbaikan?->translatedFormat('j F Y') }}.</p>
                    <p class="mt-1 text-sm text-muted">Berkas dapat ditolak bila batas perbaikan terlampaui tanpa diajukan ulang.</p>
                @else
                    {{-- TODO validasi: Q-04 (penolakan manual setelah lewat batas) --}}
                    <p class="mt-4 text-sm">Batas perbaikan sudah terlampaui. Berkas dapat ditolak dengan catatan.</p>
                    <div class="mt-4">
                        <x-button varian="bahaya" data-buka-dialog="dialog-tolak">Tolak berkas</x-button>
                    </div>
                @endif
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
                                   class="{{ $kelasIsian('berkas_fv7') }} p-2 file:mr-3 file:rounded-control file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-900"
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

        <x-dialog id="dialog-kembalikan" judul="Kembalikan ke {{ $tujuanKembali }}" :data-buka-otomatis="$dialogTerakhir === 'kembalikan' ? '' : null">
            <form id="form-kembalikan" method="post" action="{{ route('verifikasi.kembalikan', $cavet) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="kembalikan">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                {{-- Batas 14 hari kerja (BR-03). Aturan hari kerja tunduk pada validasi Pusvet. --}}
                <p class="rounded-control bg-peringatan-latar p-3 text-sm text-peringatan-teks">
                    Batas perbaikan {{ config('sisdavet.batas_perbaikan_hari_kerja') }} hari kerja, sampai
                    <strong>{{ $batasBaru->translatedFormat('l, j F Y') }}</strong>.
                </p>
                <div class="mt-4">
                    <x-field label="Catatan" name="catatan" wajib bantuan="Sebutkan bagian yang perlu diperbaiki.">
                        <textarea id="catatan" name="catatan" rows="4" maxlength="2000" required class="{{ $kelasIsian('catatan') }} py-2"
                                  aria-describedby="catatan-bantuan @error('catatan') catatan-galat @enderror" @error('catatan') aria-invalid="true" @enderror>{{ $dialogTerakhir === 'kembalikan' ? old('catatan') : '' }}</textarea>
                    </x-field>
                </div>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-kembalikan" data-teks-proses="Mengembalikan">Kembalikan ke {{ $tujuanKembali }}</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif

    @if ($diAntrean || $lewatBatas)
        <x-dialog id="dialog-tolak" judul="Tolak berkas" :data-buka-otomatis="$dialogTerakhir === 'tolak' ? '' : null">
            <form id="form-tolak" method="post" action="{{ route('verifikasi.tolak', $cavet) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="tolak">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                <p class="rounded-control bg-bahaya-latar p-3 text-sm text-bahaya-teks">
                    Berkas yang ditolak tidak dapat diubah atau diajukan ulang. Pendaftaran berikutnya dilakukan sebagai cavet baru.
                </p>
                <div class="mt-4">
                    <x-field label="Catatan penolakan" name="catatan" id="catatan-tolak" wajib bantuan="Sebutkan alasan penolakan.">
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

    @if ($status === $S::DIKEMBALIKAN && ! $lewatBatas && ! $tp1)
        <x-dialog id="dialog-ajukan-ulang" judul="Ajukan ulang ke TP-I">
            <form id="form-ajukan-ulang" method="post" action="{{ route('verifikasi.ajukan-ulang', $cavet) }}" data-kirim-sekali>
                @csrf
                <p class="text-sm">Perbaikan berkas <strong>{{ $cavet->nama }}</strong> akan diajukan ulang dan berstatus <strong>Diajukan ke TP-I</strong>.</p>
                <p class="mt-2 text-sm text-muted">Pastikan data dan dokumen sudah diperbaiki sesuai catatan.</p>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-ajukan-ulang" data-teks-proses="Mengajukan">Ajukan ulang ke TP-I</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif
</x-layouts.app>
