{{--
    Ajukan ahli waris (UC-13, FR-018). Langkah 1: cari veteran dengan NPV atau NIK di satuan sendiri.
    Langkah 2: isi tanggal meninggal dan ahli waris pertama. Ahli waris lain dan dokumen ditambahkan di layar detail.
    Variabel: $cari, $hasil (null bila belum mencari), $pengajuanAda (pengajuan penghalang per veteran_id),
    $veteran (terpilih), $penghalang (pesan BR-21), $hubungan.
--}}
<x-layouts.app judul="Ajukan ahli waris">
    @php
        $kelasIsian = 'block w-full h-11 md:h-9 px-3 rounded-md border border-input bg-card text-sm text-foreground';
    @endphp

    <x-page-header judul="Ajukan ahli waris"
                   keterangan="Pengajuan hak ahli waris untuk veteran yang didaftarkan satuan Anda." />

    @if ($veteran === null)
        <form method="get" action="{{ route('ahli-waris.create') }}" role="search" aria-label="Cari veteran"
              class="mb-4 flex flex-wrap items-end gap-3 kartu p-4">
            <div class="min-w-56 flex-1 space-y-1">
                <label for="cari" class="block text-sm font-semibold">NPV atau NIK veteran</label>
                <p id="cari-bantuan" class="text-xs text-muted-foreground">Ketik NPV lengkap (boleh dengan titik) atau NIK 16 digit.</p>
                <input id="cari" name="cari" type="search" value="{{ $cari }}" inputmode="numeric" required
                       aria-describedby="cari-bantuan" class="{{ $kelasIsian }} angka-tetap">
            </div>
            <x-button varian="sekunder" type="submit">Cari veteran</x-button>
        </form>

        @if ($hasil !== null)
            @if ($hasil->isEmpty())
                <div class="kartu p-4">
                    <p class="font-semibold">Tidak ada veteran dengan NPV atau NIK "{{ $cari }}" di satuan Anda.</p>
                    <p class="mt-1 text-sm text-muted-foreground">Pengajuan hanya untuk veteran berstatus Memenuhi syarat yang didaftarkan satuan Anda.</p>
                </div>
            @else
                <x-table keterangan="Hasil pencarian veteran">
                    <thead>
                        <tr>
                            <th scope="col">Nama</th>
                            <th scope="col">NPV</th>
                            <th scope="col">NIK</th>
                            <th scope="col">Jenis veteran</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil as $baris)
                            <tr>
                                <td class="font-medium">{{ $baris->cavet->nama }}</td>
                                <td class="angka-tetap whitespace-nowrap">{{ $baris->npv_tampil }}</td>
                                <td class="angka-tetap whitespace-nowrap">{{ $baris->cavet->nik }}</td>
                                <td>{{ $baris->golongan->jenisVeteran->nama }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($ada = $pengajuanAda->get($baris->id))
                                        {{-- BR-21: pengajuan baru baru boleh setelah pengajuan sebelumnya ditolak. --}}
                                        <span class="inline-flex items-center gap-2 text-sm">
                                            Sudah diajukan <x-status-tag :status="$ada->status->kode" />
                                        </span>
                                        <x-button varian="tautan" :href="route('ahli-waris.show', $ada)" class="ml-2">
                                            Lihat pengajuan<span class="sr-only"> {{ $baris->cavet->nama }}</span>
                                        </x-button>
                                    @elseif (! $baris->hidup)
                                        {{-- BR-21: veteran yang sudah tercatat meninggal (misalnya Anumerta) tidak dapat diajukan. --}}
                                        <span class="text-sm text-muted-foreground">Sudah tercatat meninggal</span>
                                    @else
                                        <x-button varian="tautan" :href="route('ahli-waris.create', ['veteran' => $baris->id])">
                                            Pilih<span class="sr-only"> {{ $baris->cavet->nama }}</span>
                                        </x-button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        @endif
    @else
        @php $cavet = $veteran->cavet; @endphp

        <section aria-labelledby="judul-veteran" class="mb-6 kartu p-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <h2 id="judul-veteran" class="text-base font-semibold">Veteran</h2>
                <x-button varian="tautan" :href="route('ahli-waris.create')">Ganti veteran</x-button>
            </div>
            <dl class="mt-4 grid gap-x-6 gap-y-4 md:grid-cols-4">
                <div>
                    <dt class="text-sm text-muted-foreground">Nama</dt>
                    <dd class="mt-0.5 font-semibold">{{ $cavet->nama }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">NPV</dt>
                    <dd class="angka-tetap mt-0.5">{{ $veteran->npv_tampil }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">NIK</dt>
                    <dd class="angka-tetap mt-0.5">{{ $cavet->nik }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Jenis veteran</dt>
                    <dd class="mt-0.5">{{ $veteran->golongan->jenisVeteran->nama }}</dd>
                </div>
            </dl>
        </section>

        @if ($penghalang || $errors->has('veteran_id'))
            <div role="alert" class="rounded-md border border-destructive bg-status-tolak p-4 text-sm text-destructive">
                <p class="font-semibold">Pengajuan tidak dapat dibuat.</p>
                <p class="mt-1">{{ $errors->first('veteran_id') ?: $penghalang }}</p>
                <p class="mt-2"><x-button varian="tautan" :href="route('veteran.show', $veteran)">Lihat data veteran</x-button></p>
            </div>
        @else
            <form method="post" action="{{ route('ahli-waris.store') }}" data-kirim-sekali novalidate
                  class="kartu p-4">
                @csrf
                <input type="hidden" name="veteran_id" value="{{ $veteran->id }}">

                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-(--radius-kartu) border border-destructive bg-status-tolak p-3 text-sm text-destructive">
                        <p class="flex items-center gap-2 font-semibold"><x-ikon nama="galat" class="size-4" /> Pengajuan belum tersimpan.</p>
                        <p class="mt-1">Periksa isian yang ditandai di bawah.</p>
                    </div>
                @endif

                <h2 class="text-base font-semibold">Data kematian veteran</h2>
                {{-- Disimpan pada pengajuan dan baru disalin ke data veteran saat Pusat menyetujui (D-5). --}}
                <div class="mt-4 -mb-4 grid gap-x-4 md:grid-cols-2 [&>*]:mb-4">
                    <x-field label="Tanggal meninggal" name="tanggal_meninggal" type="date" :max="now()->format('Y-m-d')"
                             bantuan="Boleh dilengkapi nanti, wajib sebelum diteruskan ke TP-I. Data veteran baru berubah setelah Pusat menyetujui." />
                </div>

                <h2 class="mt-8 text-base font-semibold">Ahli waris pertama</h2>
                <p class="mt-1 text-sm text-muted-foreground">Ahli waris lain dapat ditambahkan setelah draft tersimpan.</p>
                @include('ahli-waris._isian-ahli-waris')

                <div class="mt-6 flex flex-wrap gap-3 border-t border-border pt-4">
                    <x-button type="submit" data-teks-proses="Menyimpan">Simpan sebagai draft</x-button>
                    <x-button varian="sekunder" :href="route('ahli-waris.create')">Batal</x-button>
                </div>
            </form>
        @endif
    @endif
</x-layouts.app>
