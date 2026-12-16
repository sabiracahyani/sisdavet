{{--
    Peringatan NIK tidak cocok dengan tanggal lahir (FR-027, BR-31). Hanya peringatan, bukan penolakan.
    Selama DRAFT, surat keterangan Dukcapil menjadi dokumen wajib sebelum diteruskan. Setelah itu kalimatnya
    mengingatkan pemeriksa untuk mencocokkan surat tersebut.
    Variabel: $cavet.
--}}
@unless ($cavet->nikCocok())
    <div role="status" class="mb-6 rounded-(--radius-kartu) border border-border bg-status-peringatan p-4 text-sm text-status-peringatan-foreground">
        <p class="flex items-center gap-2 font-semibold"><x-ikon nama="info" class="size-4" /> NIK tidak cocok dengan tanggal lahir.</p>
        <p class="mt-1">
            Digit ke-7 sampai ke-12 NIK menunjukkan tanggal {{ App\Support\NikTanggalLahir::tanggalMenurutNik($cavet->nik) }},
            sedangkan tanggal lahir tercatat {{ $cavet->tanggal_lahir->format('d-m-y') }}{{ $cavet->jenis_kelamin === App\Enums\JenisKelamin::P ? ' (perempuan: tanggal ditambah 40)' : '' }}.
            @if ($cavet->status->kode === App\Enums\KodeStatusCavet::DRAFT)
                Surat keterangan Dukcapil wajib diunggah sebelum berkas diteruskan.
            @else
                Periksa surat keterangan Dukcapil pada daftar dokumen.
            @endif
        </p>
    </div>
@endunless
