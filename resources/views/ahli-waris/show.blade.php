{{--
    Detail pengajuan ahli waris (FR-018 sampai FR-022). Kiri: veteran, tanggal meninggal, ahli waris, dokumen, riwayat.
    Kanan: panel keputusan verifikasi TP-II atau TP-I, atau pencatatan hasil sidang Admin Pusat.
    Setiap aksi yang mengubah status membuka dialog konfirmasi. Transisi diperiksa ulang di PengajuanAhliWarisService.
    Variabel: $pengajuan, $kekurangan, $jenisDokumen, $hubungan, $batasBaru.
--}}
@use('App\Enums\KodeStatusPengajuan', 'S')
@use('App\Enums\KodePeran')
@use('App\Support\HariKerja')

<x-layouts.app :judul="'Ahli waris '.$pengajuan->veteran->cavet->nama">
    @php
        $pengguna = auth()->user();
        $veteran = $pengajuan->veteran;
        $cavet = $veteran->cavet;
        $status = $pengajuan->status->kode;
        $tp1 = $pengguna->punyaPeran(KodePeran::TP1);
        $bolehUbah = $pengguna->can('update', $pengajuan);
        $bolehVerifikasi = $pengguna->can('verifikasi', $pengajuan);
        $bolehTetapkan = $pengguna->can('tetapkan', $pengajuan);
        $adaPanel = $bolehVerifikasi || $bolehTetapkan;

        $riwayatTerakhir = $pengajuan->riwayatTerakhir;
        $batasPerbaikan = $status === S::DIKEMBALIKAN ? $riwayatTerakhir?->batas_perbaikan : null;
        $lewatBatas = $batasPerbaikan && HariKerja::lewatBatas($batasPerbaikan);
        $diAntrean = $bolehVerifikasi && in_array($status, [S::DRAFT, S::DIAJUKAN_KE_TP1], true);
        $tujuanTeruskan = $tp1 ? 'Pusat' : 'TP-I';
        $tujuanKembali = $tp1 ? 'TP-II' : 'pemohon';
        $dokumenPerJenis = $pengajuan->dokumen->keyBy('jenis_dokumen_id');

        $galatKeputusan = collect(['status', 'kelengkapan', 'ttd_atasan', 'hasil'])->flatMap(fn ($kunci) => $errors->get($kunci));
        $kelasIsian = fn (string $nama) => 'block w-full rounded-control border bg-surface px-3 text-base md:text-sm text-ink '
            .($errors->has($nama) ? 'border-danger' : 'border-line-strong');
        $isianAhliWarisGagal = $errors->hasAny(['nama', 'nik', 'tanggal_lahir', 'alamat', 'hubungan_keluarga_id']);
        // Dialog yang gagal divalidasi dibuka lagi agar catatan yang sudah diketik tidak hilang.
        $dialogTerakhir = old('_dialog');

        [$ruteAntrean, $labelAntrean] = match ($pengguna->kodePeran()) {
            KodePeran::PUSAT => ['ahli-waris.penetapan.index', 'Penetapan ahli waris'],
            default => ['ahli-waris.verifikasi.index', 'Verifikasi ahli waris'],
        };
    @endphp

    <x-page-header :judul="$cavet->nama"
                   :keterangan="'Pengajuan ahli waris, NPV '.$veteran->npv_tampil.', '.$cavet->satuan->nama">
        <x-slot:remah>
            <a href="{{ route($ruteAntrean) }}" class="text-brand-900 hover:underline">{{ $labelAntrean }}</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:lencana><x-status-badge :status="$status" /></x-slot:lencana>
        <x-slot:aksi>
            <x-button varian="sekunder" :href="route('veteran.show', $veteran)">Lihat data veteran</x-button>
        </x-slot:aksi>
    </x-page-header>

    {{-- Pemberitahuan status (FR-019, FR-020, FR-022). --}}
    @if ($status === S::DIKEMBALIKAN && $riwayatTerakhir)
        <div @class([
            'mb-6 rounded-card border p-4 text-sm',
            'border-danger bg-bahaya-latar text-bahaya-teks' => $lewatBatas,
            'border-peringatan-teks/40 bg-peringatan-latar text-peringatan-teks' => ! $lewatBatas,
        ])>
            <div class="flex flex-wrap items-center gap-3">
                <p class="font-semibold">Pengajuan dikembalikan untuk diperbaiki.</p>
                <x-sisa-hari :batas="$batasPerbaikan" />
            </div>
            <p class="mt-1 whitespace-pre-line">Catatan: {{ $riwayatTerakhir->catatan }}</p>
            @if ($batasPerbaikan)
                <p class="mt-1">Batas perbaikan {{ $batasPerbaikan->translatedFormat('l, j F Y') }}.</p>
            @endif
            @if ($lewatBatas)
                {{-- TODO validasi: Q-04 (penolakan manual setelah lewat batas) --}}
                <p class="mt-1">Batas sudah terlampaui. Pengajuan tidak dapat diubah atau diajukan ulang, dan dapat ditolak oleh TP-II atau TP-I.</p>
            @endif
        </div>
    @elseif ($status === S::DITOLAK)
        <div class="mb-6 rounded-card border border-danger bg-bahaya-latar p-4 text-sm text-bahaya-teks">
            <p class="font-semibold">Pengajuan ini ditolak dan tidak dapat diubah atau diajukan ulang.</p>
            @if ($riwayatTerakhir?->catatan)
                <p class="mt-1 whitespace-pre-line">Catatan penolakan: {{ $riwayatTerakhir->catatan }}</p>
            @endif
            @if ($pengajuan->catatan)
                <p class="mt-1 whitespace-pre-line">Alasan penolakan Pusat (hanya terlihat oleh Admin Pusat): {{ $pengajuan->catatan }}</p>
            @endif
            <p class="mt-1">Pengajuan baru untuk veteran ini dapat dibuat lewat menu Ajukan ahli waris.</p>
        </div>
    @elseif ($status === S::DISETUJUI)
        <div class="mb-6 rounded-card border border-berhasil-teks/40 bg-berhasil-latar p-4 text-sm text-berhasil-teks">
            <p class="font-semibold">Pengajuan disetujui. Ahli waris tercatat pada data veteran.</p>
            <p class="mt-1">Status veteran tercatat meninggal sejak {{ $veteran->tanggal_meninggal?->translatedFormat('j F Y') }}.</p>
        </div>
    @endif

    <div @class(['grid gap-6', 'xl:grid-cols-[1fr_380px]' => $adaPanel])>
        <div class="min-w-0 space-y-6">
            {{-- Veteran dan data kematian. Tanggal disimpan pada pengajuan sampai disetujui (D-5). --}}
            <section aria-labelledby="judul-veteran" class="rounded-card border border-line bg-surface p-4 md:p-6">
                <h2 id="judul-veteran" class="text-xl font-semibold">Veteran</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-2">
                    @foreach ([
                        'NPV' => $veteran->npv_tampil,
                        'NIK' => $cavet->nik,
                        'Jenis veteran' => $veteran->golongan->jenisVeteran->nama.', '.$veteran->golongan->nama,
                        'Provinsi domisili' => $cavet->provinsi->nama,
                    ] as $label => $nilai)
                        <div>
                            <dt class="text-sm text-muted">{{ $label }}</dt>
                            <dd @class(['mt-0.5', 'angka-tetap' => in_array($label, ['NPV', 'NIK'], true)])>{{ $nilai }}</dd>
                        </div>
                    @endforeach
                    <div class="md:col-span-2">
                        <dt class="text-sm text-muted">Tanggal meninggal pada pengajuan</dt>
                        <dd @class(['mt-0.5', 'text-muted' => ! $pengajuan->tanggal_meninggal])>
                            {{ $pengajuan->tanggal_meninggal?->translatedFormat('j F Y') ?? 'Belum diisi' }}
                        </dd>
                    </div>
                </dl>

                @if ($bolehUbah)
                    <form method="post" action="{{ route('ahli-waris.update', $pengajuan) }}" data-kirim-sekali novalidate
                          class="mt-4 grid gap-x-4 border-t border-line pt-4 md:grid-cols-[1fr_auto] max-md:[&>*]:mb-4">
                        @csrf
                        @method('put')
                        <x-field label="Ubah tanggal meninggal" name="tanggal_meninggal" type="date" wajib
                                 :nilai="$pengajuan->tanggal_meninggal?->format('Y-m-d')" :max="now()->format('Y-m-d')" />
                        <div class="md:col-start-2 md:row-start-3 md:mt-1">
                            <x-button varian="sekunder" type="submit" data-teks-proses="Menyimpan">Simpan tanggal</x-button>
                        </div>
                    </form>
                @endif
            </section>

            {{-- Ahli waris (A-06: satu pengajuan bisa memuat beberapa ahli waris). --}}
            <section aria-labelledby="judul-ahli-waris" class="space-y-4">
                <h2 id="judul-ahli-waris" class="text-xl font-semibold">Ahli waris</h2>

                @if ($pengajuan->detail->isEmpty())
                    <div class="rounded-card border border-line bg-surface p-6">
                        <p class="font-semibold">Belum ada ahli waris.</p>
                        <p class="mt-1 text-sm text-muted">Pengajuan perlu sedikitnya satu ahli waris sebelum diteruskan ke TP-I.</p>
                    </div>
                @else
                    <x-table keterangan="Ahli waris pada pengajuan ini">
                        <thead>
                            <tr>
                                <th scope="col">Nama</th>
                                <th scope="col">NIK</th>
                                <th scope="col">Tanggal lahir</th>
                                <th scope="col">Hubungan</th>
                                <th scope="col">Alamat</th>
                                @if ($bolehUbah)
                                    <th scope="col">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengajuan->detail as $detail)
                                <tr>
                                    <td class="font-semibold">{{ $detail->ahliWaris->nama }}</td>
                                    <td class="angka-tetap whitespace-nowrap">{{ $detail->ahliWaris->nik }}</td>
                                    <td class="whitespace-nowrap">{{ $detail->ahliWaris->tanggal_lahir->translatedFormat('j M Y') }}</td>
                                    <td>{{ $detail->hubunganKeluarga->nama }}</td>
                                    <td class="min-w-48 whitespace-pre-line">{{ $detail->ahliWaris->alamat }}</td>
                                    @if ($bolehUbah)
                                        <td class="whitespace-nowrap">
                                            <x-button varian="tautan" data-buka-dialog="dialog-lepas-{{ $detail->id }}">
                                                Lepas<span class="sr-only"> {{ $detail->ahliWaris->nama }}</span>
                                            </x-button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif

                @if ($bolehUbah)
                    <details class="rounded-card border border-line bg-surface p-4 md:p-6" @if ($isianAhliWarisGagal) open @endif>
                        <summary class="text-sm font-semibold text-brand-900">Tambah ahli waris</summary>
                        <form method="post" action="{{ route('ahli-waris.pewaris.store', $pengajuan) }}" data-kirim-sekali novalidate>
                            @csrf
                            @if ($isianAhliWarisGagal)
                                <p role="alert" class="mt-4 rounded-control border border-danger bg-bahaya-latar p-3 text-sm text-bahaya-teks">
                                    Ahli waris belum tersimpan. Periksa isian yang ditandai.
                                </p>
                            @endif
                            @include('ahli-waris._isian-ahli-waris')
                            <div class="mt-6">
                                <x-button type="submit" varian="sekunder" data-teks-proses="Menyimpan">Tambah ahli waris</x-button>
                            </div>
                        </form>
                    </details>
                @endif
            </section>

            {{-- Dokumen pengajuan. Daftar dan status wajib [Perlu Validasi Pusvet]. TODO validasi: Q-19 --}}
            <section id="dokumen" aria-labelledby="judul-dokumen" class="scroll-mt-20 space-y-4">
                <h2 id="judul-dokumen" class="text-xl font-semibold">Dokumen</h2>

                @if ($bolehUbah)
                    @php $maksMb = config('sisdavet.dokumen_maks_kb') / 1024; @endphp
                    <form method="post" action="{{ route('ahli-waris.dokumen.store', $pengajuan) }}" enctype="multipart/form-data"
                          data-kirim-sekali novalidate
                          class="grid gap-x-4 rounded-card border border-line bg-surface p-4 md:grid-cols-[1fr_1fr_auto] md:p-6 max-md:[&>*]:mb-4">
                        @csrf
                        <x-field label="Jenis dokumen" name="jenis_dokumen_id" wajib>
                            <select id="jenis_dokumen_id" name="jenis_dokumen_id" required class="{{ $kelasIsian('jenis_dokumen_id') }} h-11 md:h-10"
                                    @error('jenis_dokumen_id') aria-describedby="jenis_dokumen_id-galat" aria-invalid="true" @enderror>
                                <option value="">Pilih jenis dokumen</option>
                                @foreach ($jenisDokumen as $jenis)
                                    <option value="{{ $jenis->id }}" @selected((string) old('jenis_dokumen_id') === (string) $jenis->id)>
                                        {{ $jenis->nama }}{{ $jenis->wajib ? ' (wajib)' : '' }}{{ $dokumenPerJenis->has($jenis->id) ? ', sudah diunggah' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field label="Berkas" name="berkas" wajib
                                 bantuan="PDF, JPG, atau PNG. Paling besar {{ $maksMb }} MB. Unggah ulang jenis yang sama menggantikan berkas sebelumnya.">
                            <input id="berkas" name="berkas" type="file" required
                                   accept="{{ collect(config('sisdavet.dokumen_tipe'))->map(fn ($t) => '.'.$t)->implode(',') }}"
                                   class="{{ $kelasIsian('berkas') }} p-2 file:mr-3 file:rounded-control file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-900"
                                   aria-describedby="berkas-bantuan @error('berkas') berkas-galat @enderror" @error('berkas') aria-invalid="true" @enderror>
                        </x-field>
                        <div class="md:col-start-3 md:row-start-3 md:mt-1">
                            <x-button type="submit" data-teks-proses="Mengunggah">Unggah dokumen</x-button>
                        </div>
                    </form>
                @endif

                <x-table keterangan="Dokumen pengajuan ahli waris {{ $cavet->nama }}">
                    <thead>
                        <tr>
                            <th scope="col">Jenis dokumen</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Nama berkas</th>
                            <th scope="col">Ukuran</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jenisDokumen as $jenis)
                            @php $dok = $dokumenPerJenis->get($jenis->id); @endphp
                            <tr>
                                <td class="font-semibold">{{ $jenis->nama }}</td>
                                <td class="whitespace-nowrap">{{ $jenis->wajib ? 'Wajib' : 'Tidak wajib' }}</td>
                                <td class="wrap-anywhere">
                                    @if ($dok)
                                        {{ $dok->nama_file }}
                                    @else
                                        <span class="text-muted">Belum diunggah</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $dok?->ukuranTampil() }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($dok)
                                        <x-button varian="tautan" :href="route('ahli-waris.dokumen.unduh', [$pengajuan, $dok])">
                                            Unduh<span class="sr-only"> {{ $jenis->nama }}</span>
                                        </x-button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </section>

            {{-- Riwayat status (FR-021). --}}
            <section aria-labelledby="judul-riwayat" class="rounded-card border border-line bg-surface p-4 md:p-6">
                <h2 id="judul-riwayat" class="text-xl font-semibold">Riwayat status</h2>
                <p class="mt-1 text-sm text-muted">Urut dari yang terbaru. Riwayat tidak dapat diubah atau dihapus.</p>

                <ol class="mt-4 divide-y divide-line">
                    @foreach ($pengajuan->riwayatStatus as $riwayat)
                        <li class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                @if ($riwayat->statusAsal)
                                    <x-status-badge :status="$riwayat->statusAsal->kode" />
                                    <span class="text-muted">menjadi</span>
                                @else
                                    <span class="text-muted">Dibuat sebagai</span>
                                @endif
                                <x-status-badge :status="$riwayat->statusTujuan->kode" />
                            </div>
                            <p class="mt-1 text-sm">
                                {{ $riwayat->pengguna->nama }}, {{ $riwayat->pengguna->satuan->nama }}
                                <span class="text-muted">
                                    <time datetime="{{ $riwayat->created_at->toIso8601String() }}">{{ $riwayat->created_at->translatedFormat('j F Y, H.i') }}</time>
                                </span>
                            </p>
                            @if ($riwayat->catatan)
                                <p class="mt-1 text-sm whitespace-pre-line">Catatan: {{ $riwayat->catatan }}</p>
                            @endif
                            @if ($riwayat->batas_perbaikan)
                                <p class="mt-1 text-sm">Batas perbaikan: {{ $riwayat->batas_perbaikan->translatedFormat('j F Y') }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        @if ($adaPanel)
            <section aria-labelledby="judul-keputusan" class="h-fit rounded-card border border-line bg-surface p-4 md:p-6 xl:sticky xl:top-20">
                <h2 id="judul-keputusan" class="text-xl font-semibold">{{ $bolehTetapkan ? 'Hasil sidang' : 'Keputusan' }}</h2>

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

                @if ($bolehTetapkan)
                    {{-- Sidang Pusat di luar sistem. Pusat tidak mengembalikan berkas (BR-22). --}}
                    <p class="mt-4 text-sm">Catat hasil sidang Pusat setelah sidang dilaksanakan. Hasil tidak dapat diubah setelah tersimpan.</p>
                    <div class="mt-4 flex flex-col gap-3">
                        <x-button data-buka-dialog="dialog-setujui">Setujui pengajuan</x-button>
                        <x-button varian="bahaya" data-buka-dialog="dialog-tolak-pusat">Tolak pengajuan</x-button>
                    </div>
                @elseif ($diAntrean)
                    @if ($kekurangan !== [])
                        <div class="mt-4 rounded-control bg-peringatan-latar p-3 text-sm text-peringatan-teks">
                            <p class="font-semibold">Belum dapat diteruskan ke {{ $tujuanTeruskan }}:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                                @foreach ($kekurangan as $butir)
                                    <li>{{ $butir }}</li>
                                @endforeach
                            </ul>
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
                        <x-button varian="bahaya" data-buka-dialog="dialog-tolak" data-perlu-ttd disabled>Tolak pengajuan</x-button>
                    </div>
                @elseif ($status === S::DIKEMBALIKAN)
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
                        <p class="mt-4 text-sm">Perbaiki isian atau dokumen sesuai catatan, lalu ajukan ulang ke TP-I sebelum batas perbaikan.</p>
                        <div class="mt-4">
                            <x-button data-buka-dialog="dialog-ajukan-ulang" :disabled="$kekurangan !== []">Ajukan ulang ke TP-I</x-button>
                        </div>
                    @elseif (! $lewatBatas)
                        <p class="mt-4 text-sm">Menunggu perbaikan dari TP-II sampai {{ $batasPerbaikan?->translatedFormat('j F Y') }}.</p>
                        <p class="mt-1 text-sm text-muted">Pengajuan dapat ditolak bila batas perbaikan terlampaui tanpa diajukan ulang.</p>
                    @else
                        {{-- TODO validasi: Q-04 (penolakan manual setelah lewat batas) --}}
                        <p class="mt-4 text-sm">Batas perbaikan sudah terlampaui. Pengajuan dapat ditolak dengan catatan.</p>
                        <div class="mt-4">
                            <x-button varian="bahaya" data-buka-dialog="dialog-tolak">Tolak pengajuan</x-button>
                        </div>
                    @endif
                @endif
            </section>
        @endif
    </div>

    {{-- Dialog lepas ahli waris. --}}
    @if ($bolehUbah)
        @foreach ($pengajuan->detail as $detail)
            <x-dialog id="dialog-lepas-{{ $detail->id }}" judul="Lepas ahli waris">
                <form id="form-lepas-{{ $detail->id }}" method="post" action="{{ route('ahli-waris.pewaris.destroy', [$pengajuan, $detail]) }}" data-kirim-sekali>
                    @csrf
                    @method('delete')
                    <p class="text-sm"><strong>{{ $detail->ahliWaris->nama }}</strong> akan dilepas dari pengajuan ini. Data orangnya tetap tersimpan.</p>
                </form>
                <x-slot:kaki>
                    <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                    <x-button varian="bahaya" type="submit" form="form-lepas-{{ $detail->id }}" data-teks-proses="Melepas">Lepas ahli waris</x-button>
                </x-slot:kaki>
            </x-dialog>
        @endforeach
    @endif

    {{-- Dialog keputusan verifikasi. Nilai centang disalin ke input tersembunyi oleh resources/js/app.js. --}}
    @if ($diAntrean)
        <x-dialog id="dialog-teruskan" judul="Teruskan ke {{ $tujuanTeruskan }}" :data-buka-otomatis="$dialogTerakhir === 'teruskan' ? '' : null">
            <form id="form-teruskan" method="post" action="{{ route('ahli-waris.verifikasi.teruskan', $pengajuan) }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="_dialog" value="teruskan">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                <p class="text-sm">
                    Pengajuan ahli waris <strong>{{ $cavet->nama }}</strong> akan berstatus
                    <strong>{{ $tp1 ? 'Diteruskan ke Pusat' : 'Diajukan ke TP-I' }}</strong> dan keluar dari antrean Anda.
                </p>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-teruskan" data-teks-proses="Meneruskan">Teruskan ke {{ $tujuanTeruskan }}</x-button>
            </x-slot:kaki>
        </x-dialog>

        <x-dialog id="dialog-kembalikan" judul="Kembalikan ke {{ $tujuanKembali }}" :data-buka-otomatis="$dialogTerakhir === 'kembalikan' ? '' : null">
            <form id="form-kembalikan" method="post" action="{{ route('ahli-waris.verifikasi.kembalikan', $pengajuan) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="kembalikan">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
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

    @if ($diAntrean || ($bolehVerifikasi && $lewatBatas))
        <x-dialog id="dialog-tolak" judul="Tolak pengajuan" :data-buka-otomatis="$dialogTerakhir === 'tolak' ? '' : null">
            <form id="form-tolak" method="post" action="{{ route('ahli-waris.verifikasi.tolak', $pengajuan) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="_dialog" value="tolak">
                <input type="hidden" name="ttd_atasan" value="0" data-salin-ttd>
                <p class="rounded-control bg-bahaya-latar p-3 text-sm text-bahaya-teks">
                    Pengajuan yang ditolak tidak dapat diubah atau diajukan ulang. Pengajuan berikutnya dibuat sebagai pengajuan baru.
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
                <x-button varian="bahaya" type="submit" form="form-tolak" data-teks-proses="Menolak">Tolak pengajuan</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif

    @if ($bolehVerifikasi && $status === S::DIKEMBALIKAN && ! $lewatBatas && ! $tp1)
        <x-dialog id="dialog-ajukan-ulang" judul="Ajukan ulang ke TP-I">
            <form id="form-ajukan-ulang" method="post" action="{{ route('ahli-waris.verifikasi.ajukan-ulang', $pengajuan) }}" data-kirim-sekali>
                @csrf
                <p class="text-sm">Perbaikan pengajuan ahli waris <strong>{{ $cavet->nama }}</strong> akan diajukan ulang dan berstatus <strong>Diajukan ke TP-I</strong>.</p>
                <p class="mt-2 text-sm text-muted">Pastikan isian dan dokumen sudah diperbaiki sesuai catatan.</p>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-ajukan-ulang" data-teks-proses="Mengajukan">Ajukan ulang ke TP-I</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif

    {{-- Dialog hasil sidang Pusat (FR-020, D-5). --}}
    @if ($bolehTetapkan)
        <x-dialog id="dialog-setujui" judul="Setujui pengajuan">
            <form id="form-setujui" method="post" action="{{ route('ahli-waris.penetapan.store', $pengajuan) }}" data-kirim-sekali>
                @csrf
                <input type="hidden" name="hasil" value="DISETUJUI">
                <p class="text-sm">Pengajuan ahli waris <strong>{{ $cavet->nama }}</strong> akan berstatus <strong>Disetujui</strong>.</p>
                <p class="mt-2 rounded-control bg-peringatan-latar p-3 text-sm text-peringatan-teks">
                    Data veteran akan berubah: status menjadi meninggal dengan tanggal meninggal
                    <strong>{{ $pengajuan->tanggal_meninggal?->translatedFormat('j F Y') ?? 'belum diisi' }}</strong>.
                    Hasil tidak dapat diubah setelah tersimpan.
                </p>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button type="submit" form="form-setujui" data-teks-proses="Menyimpan">Setujui pengajuan</x-button>
            </x-slot:kaki>
        </x-dialog>

        <x-dialog id="dialog-tolak-pusat" judul="Tolak pengajuan" :data-buka-otomatis="$errors->has('alasan') ? '' : null">
            <form id="form-tolak-pusat" method="post" action="{{ route('ahli-waris.penetapan.store', $pengajuan) }}" data-kirim-sekali novalidate>
                @csrf
                <input type="hidden" name="hasil" value="DITOLAK">
                <p class="rounded-control bg-bahaya-latar p-3 text-sm text-bahaya-teks">
                    Pengajuan akan berstatus Ditolak. Data veteran tidak berubah. Hasil tidak dapat diubah setelah tersimpan.
                </p>
                <div class="mt-4">
                    {{-- TODO validasi: Q-19 (siapa yang boleh melihat alasan penolakan) --}}
                    <x-field label="Alasan penolakan" name="alasan" wajib bantuan="Hanya terlihat oleh Admin Pusat.">
                        <textarea id="alasan" name="alasan" rows="4" maxlength="2000" required class="{{ $kelasIsian('alasan') }} py-2"
                                  aria-describedby="alasan-bantuan @error('alasan') alasan-galat @enderror" @error('alasan') aria-invalid="true" @enderror>{{ old('alasan') }}</textarea>
                    </x-field>
                </div>
            </form>
            <x-slot:kaki>
                <x-button varian="sekunder" data-tutup-dialog>Batal</x-button>
                <x-button varian="bahaya" type="submit" form="form-tolak-pusat" data-teks-proses="Menolak">Tolak pengajuan</x-button>
            </x-slot:kaki>
        </x-dialog>
    @endif
</x-layouts.app>
