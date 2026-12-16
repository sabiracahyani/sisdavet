{{--
    Detail veteran baca saja (FR-015, BR-20). Data diri diambil dari cavet asal, veteran tidak menyalinnya.
    Tidak ada tombol ubah atau hapus. Pengecualian: Admin Pusat mencatat KEP Menhan (FR-026).
    Ahli waris berasal dari pengajuan yang DISETUJUI, atau dari Cavet Anumerta (FR-025).
--}}
<x-layouts.app :judul="$veteran->cavet->nama">
    @php
        $cavet = $veteran->cavet;
        $penetapan = $cavet->penetapan;
        $disetujui = $veteran->pengajuanAhliWaris->first(fn ($p) => $p->status->kode === App\Enums\KodeStatusPengajuan::DISETUJUI);
        // Ahli waris tercatat: dari pengajuan DISETUJUI, atau dari Cavet Anumerta saat penetapan MS.
        $ahliWarisTercatat = $disetujui?->detail ?? ($cavet->ahliWaris->isNotEmpty() ? $cavet->ahliWaris : null);
        $bolehCatatKep = auth()->user()->can('catatKep', App\Models\Veteran::class);
        $kepGagal = $errors->hasAny(['nomor_kep', 'tanggal_kep', 'nomor_urut_kep']);
    @endphp

    <x-page-header :judul="$cavet->nama" :keterangan="'Veteran '.$veteran->golongan->jenisVeteran->nama">
        <x-slot:remah>
            <a href="{{ route('veteran.index') }}" class="text-primary hover:underline">Data veteran</a>
            <span aria-hidden="true">/</span> {{ $cavet->nama }}
        </x-slot:remah>
        <x-slot:aksi>
            @can('create', [App\Models\PengajuanAhliWaris::class, $veteran])
                <x-button :href="route('ahli-waris.create', ['veteran' => $veteran->id])">Ajukan ahli waris</x-button>
            @endcan
            <x-button varian="sekunder" :href="route('cavet.show', $cavet)">Lihat berkas cavet asal</x-button>
        </x-slot:aksi>
    </x-page-header>

    <div class="space-y-4">
        <section aria-labelledby="judul-npv" class="kartu p-4">
            <h2 id="judul-npv" class="text-base font-semibold">Nomor Pokok Veteran</h2>
            <p class="angka-tetap mt-2 text-2xl font-semibold text-primary">{{ $veteran->npv_tampil }}</p>
            <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-sm text-muted-foreground">Golongan</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->nama }} ({{ $veteran->golongan->jenisVeteran->kode }})</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Jenis veteran</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->jenisVeteran->nama }}</dd>
                </div>
                {{-- Status hidup ditulis sebagai rincian, bukan lencana di samping nama. --}}
                <div>
                    <dt class="text-sm text-muted-foreground">Status</dt>
                    <dd class="mt-0.5 font-semibold">{{ $veteran->hidup ? 'Hidup' : 'Meninggal' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Tanggal meninggal</dt>
                    <dd @class(['mt-0.5', 'text-muted-foreground' => ! $veteran->tanggal_meninggal])>{{ $veteran->tanggal_meninggal?->translatedFormat('j F Y') ?? 'Tidak ada' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Masa bakti</dt>
                    <dd @class(['mt-0.5', 'text-muted-foreground' => ! $cavet->masaBaktiTampil()])>{{ $cavet->masaBaktiTampil() ?? 'Tidak tercatat' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Nomor pendaftaran</dt>
                    <dd @class(['mt-0.5 angka-tetap', 'text-muted-foreground' => ! $cavet->nomor_pendaftaran])>{{ $cavet->nomor_pendaftaran ?? 'Tidak tercatat' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Tanggal pendaftaran</dt>
                    <dd @class(['mt-0.5', 'text-muted-foreground' => ! $cavet->tanggal_pendaftaran])>{{ $cavet->tanggal_pendaftaran?->translatedFormat('j F Y') ?? 'Tidak tercatat' }}</dd>
                </div>
            </dl>
        </section>

        {{-- KEP Menhan terbit di luar sistem sekitar satu bulan setelah sidang (FR-026, W-08). --}}
        <section aria-labelledby="judul-kep" class="kartu p-4">
            <h2 id="judul-kep" class="text-base font-semibold">KEP Menhan</h2>
            @if ($veteran->menungguKep())
                <p class="mt-1 text-sm"><x-status-tag label="Menunggu KEP" nada="proses" /></p>
                <p class="mt-2 text-sm text-muted-foreground">KEP belum dicatat. Veteran ini belum masuk hitungan tahun mana pun di dashboard.</p>
            @else
                <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">Nomor KEP</dt>
                        <dd class="mt-0.5">{{ $veteran->nomor_kep }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Tanggal KEP</dt>
                        <dd class="mt-0.5">{{ $veteran->tanggal_kep->translatedFormat('j F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Nomor urut dalam KEP</dt>
                        <dd class="mt-0.5">{{ $veteran->nomor_urut_kep }}</dd>
                    </div>
                </dl>
            @endif

            @if ($bolehCatatKep)
                <details class="mt-4" @if ($kepGagal || $veteran->menungguKep()) open @endif>
                    <summary class="text-sm font-semibold text-primary">{{ $veteran->menungguKep() ? 'Catat KEP' : 'Koreksi KEP' }}</summary>
                    <form method="post" action="{{ route('veteran.kep', $veteran) }}" data-kirim-sekali novalidate class="mt-4">
                        @csrf
                        @method('PUT')
                        @if ($kepGagal)
                            <p role="alert" class="mb-4 rounded-md border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                                KEP belum tersimpan. Periksa isian yang ditandai.
                            </p>
                        @endif
                        <div class="-mb-4 grid gap-x-4 md:grid-cols-3 [&>*]:mb-4">
                            <x-field label="Nomor KEP" name="nomor_kep" wajib maxlength="60" bantuan="Contoh KEP/1508/M/VII/2026." :nilai="$veteran->nomor_kep" />
                            <x-field label="Tanggal KEP" name="tanggal_kep" type="date" wajib :max="now()->format('Y-m-d')"
                                     bantuan="Menentukan tahun veteran di dashboard." :nilai="$veteran->tanggal_kep?->format('Y-m-d')" />
                            <x-field label="Nomor urut dalam KEP" name="nomor_urut_kep" type="number" wajib min="1" inputmode="numeric"
                                     bantuan="Tidak boleh sama dengan veteran lain pada KEP yang sama." :nilai="$veteran->nomor_urut_kep" />
                        </div>
                        <div class="mt-6">
                            <x-button type="submit" data-teks-proses="Menyimpan">Simpan KEP</x-button>
                        </div>
                    </form>
                </details>
            @endif
        </section>

        <section aria-labelledby="judul-diri" class="kartu p-4">
            <h2 id="judul-diri" class="text-base font-semibold">Data diri</h2>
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
                        <dt class="text-sm text-muted-foreground">{{ $label }}</dt>
                        <dd @class(['mt-0.5', 'angka-tetap' => $label === 'NIK'])>{{ $nilai }}</dd>
                    </div>
                @endforeach
                <div class="md:col-span-2">
                    <dt class="text-sm text-muted-foreground">Alamat</dt>
                    <dd class="mt-0.5 whitespace-pre-line">{{ $cavet->alamat }}</dd>
                </div>
            </dl>
        </section>

        @if ($penetapan)
            <section aria-labelledby="judul-penetapan" class="kartu p-4">
                <h2 id="judul-penetapan" class="text-base font-semibold">Penetapan</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">Tanggal sidang</dt>
                        <dd class="mt-0.5">{{ $penetapan->tanggal_sidang->translatedFormat('j F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Nomor berita acara</dt>
                        <dd class="mt-0.5">{{ $penetapan->nomor_berita_acara }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Dicatat oleh</dt>
                        <dd class="mt-0.5">{{ $penetapan->pengguna->nama }}, {{ $penetapan->created_at->translatedFormat('j F Y') }}</dd>
                    </div>
                </dl>
            </section>
        @endif

        {{-- Ahli waris tercatat berasal dari pengajuan yang DISETUJUI Admin Pusat (FR-020) atau dari Cavet Anumerta (FR-025). --}}
        <section aria-labelledby="judul-ahli-waris" class="space-y-4">
            <h2 id="judul-ahli-waris" class="text-base font-semibold">Ahli waris</h2>

            @if ($ahliWarisTercatat)
                <x-table :aksi="false" keterangan="Ahli waris tercatat untuk veteran {{ $cavet->nama }}">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NIK</th>
                            <th scope="col">Hubungan</th>
                            <th scope="col">Tanggal lahir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ahliWarisTercatat as $detail)
                            <tr>
                                <td class="font-medium">{{ $detail->ahliWaris->nama }}</td>
                                <td class="angka-tetap whitespace-nowrap">{{ $detail->ahliWaris->nik }}</td>
                                <td>{{ $detail->hubunganKeluarga->nama }}</td>
                                <td class="whitespace-nowrap">{{ $detail->ahliWaris->tanggal_lahir->translatedFormat('j M Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @else
                <div class="kartu p-4">
                    <p class="font-semibold">Belum ada ahli waris tercatat.</p>
                    <p class="mt-1 text-sm text-muted-foreground">Ahli waris tercatat setelah pengajuan ahli waris disetujui Admin Pusat.</p>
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
                                <td><x-status-tag :status="$p->status->kode" /></td>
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
