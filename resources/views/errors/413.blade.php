{{--
    Kiriman melebihi batas post_max_size PHP (PostTooLargeException), biasanya berkas unggahan terlalu besar.
    Dirender lewat bootstrap/app.php agar halaman debug tidak memuat isi kiriman yang besar ke memori.
    Variabel: $kembali (URL halaman asal di situs ini, atau null).
--}}
<x-layouts.galat judul="Berkas terlalu besar" kode="413">
    <p>Berkas yang dipilih melebihi batas ukuran unggahan, jadi belum tersimpan.</p>
    <p class="text-muted-foreground">Ukuran berkas paling besar {{ config('sisdavet.dokumen_maks_kb') / 1024 }} MB. Perkecil atau pindai ulang berkas dengan resolusi lebih rendah, lalu unggah lagi.</p>
    @if ($kembali ?? null)
        <p><x-button varian="tautan" :href="$kembali">Kembali ke halaman sebelumnya</x-button></p>
    @endif
</x-layouts.galat>
