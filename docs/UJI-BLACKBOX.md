# Tabel Uji Black Box SISDAVET

Pengujian black box per use case (PRD SC-01). Setiap kasus mengacu ke kriteria penerimaan FR di `docs/PRD.md`.

Isi kolom **Hasil sebenarnya** dengan apa yang benar-benar tampil, dan kolom **Status** dengan **Berhasil** atau **Gagal**. Hasil dicatat apa adanya, termasuk yang gagal. Untuk kasus yang gagal, simpan tangkapan layar dan catat nomornya di bagian Temuan.

Tanggal uji: ...................  Penguji: ...................  Lingkungan: lokal (`php artisan serve`) / Vercel

## Persiapan dan data uji

1. `php artisan migrate:fresh --seed` (database pengembangan dikosongkan lalu diisi data master dan data demo fiktif).
2. `npm run build`, lalu `php artisan serve`, lalu buka `http://127.0.0.1:8000/masuk`.
3. Akun demo, kata sandi semua `demo12345`:

| Username | Peran | Satuan |
|---|---|---|
| `operator.tp2` | Operator TP-II | TP-II Bandung (contoh) |
| `operator.tp1` | Operator TP-I | TP-I Jawa Barat (contoh), induk TP-II Bandung dan TP-II Bogor |
| `admin.pusat` | Admin Pusat | Pusat Veteran (contoh) |

4. Data cavet uji (fiktif). NIK 16 digit berawalan `3273000000`, contoh:
   - Cavet A `3273000000000001` (jalur MS sampai NPV)
   - Cavet B `3273000000000002` (jalur TMS)
   - Cavet C `3273000000000003` (jalur ditolak)
   - Cavet D `3273000000000004` (untuk dihapus)
5. Berkas uji: dua atau tiga PDF, JPG, atau PNG kecil, satu berkas `.docx`, satu berkas antara 2 dan 4 MB, satu berkas sedikit di atas 4 MB, dan satu berkas di atas 12 MB.
6. Veteran demo: 41 orang bernama "Veteran Contoh NN" dengan NIK berawalan `99`, tersebar di TP-II Bandung, Bogor, Surabaya, dan Malang.

Kolom **Langkah** memakai nama menu dan tombol seperti yang tampil di aplikasi.

## UC-01 Login (FR-001)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-01 | Masuk dengan akun benar | Isi `operator.tp2` dan `demo12345`, klik Masuk | Masuk ke Dashboard. Nama dan peran tampil di kanan atas | | |
| BB-02 | Masuk sebagai tiap peran | Ulangi BB-01 dengan `operator.tp1` dan `admin.pusat` | Masing-masing masuk ke Dashboard dengan menu sesuai perannya | | |
| BB-03 | Kata sandi salah | Isi `operator.tp2` dengan kata sandi `salah123` | Tetap di halaman masuk dengan pesan "Username atau kata sandi salah." | | |
| BB-04 | Username tidak dikenal | Isi username `tidak.ada` | Pesan yang sama dengan BB-03, tidak membocorkan bahwa akun tidak ada | | |
| BB-05 | Isian kosong | Klik Masuk tanpa mengisi apa pun | Pesan wajib diisi pada username dan kata sandi | | |
| BB-06 | Percobaan berulang | Salah kata sandi 6 kali berturut-turut | Muncul pesan "Terlalu banyak percobaan masuk. Coba lagi dalam ... detik." | | |
| BB-07 | Akun nonaktif | Jalankan `php artisan tinker --execute="App\Models\Pengguna::where('username','operator.tp1')->update(['aktif'=>false]);"`, lalu masuk sebagai `operator.tp1`. Setelah selesai, kembalikan dengan `'aktif'=>true` | Ditolak dengan pesan "Akun ini nonaktif. Hubungi Admin Pusat untuk mengaktifkannya." | | |
| BB-08 | Halaman tanpa login | Keluar, lalu buka `http://127.0.0.1:8000/cavet` langsung | Dialihkan ke halaman masuk | | |
| BB-09 | Tidak ada registrasi publik | Periksa halaman masuk | Tidak ada tautan daftar akun atau lupa kata sandi | | |
| BB-10 | Keluar | Klik Keluar | Kembali ke halaman masuk. Membuka `/dashboard` setelahnya dialihkan ke halaman masuk | | |
| BB-109 | Tampilkan kata sandi | Di halaman masuk, ketik kata sandi, klik ikon mata di ujung kanan kolom | Kata sandi terlihat sebagai teks dan ikon berubah menjadi mata dicoret. Klik lagi, kata sandi kembali tersembunyi | | |
| BB-110 | Masuk saat kata sandi terlihat | Tampilkan kata sandi dengan ikon mata, lalu klik Masuk dengan akun benar | Masuk ke Dashboard seperti BB-01 | | |

## Pembatasan akses menurut peran dan satuan (FR-002, SC-04)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-11 | Menu sesuai peran | Bandingkan menu ketiga akun | Semua peran: Dashboard, Data cavet, Data veteran. TP-II: Verifikasi berkas, Ajukan ahli waris, Verifikasi ahli waris. TP-I: Verifikasi berkas, Verifikasi ahli waris. Pusat: Verifikasi akhir, Penetapan, Penetapan ahli waris | | |
| BB-12 | Fitur di luar peran diakses langsung | Sebagai `operator.tp1`, buka `http://127.0.0.1:8000/verifikasi-akhir` | Halaman 403 berbahasa Indonesia | | |
| BB-13 | TP-II membuka veteran satuan lain | Sebagai `admin.pusat`, buka satu veteran milik TP-II Bogor di Data veteran dan salin alamatnya (misalnya `/veteran/15`). Masuk sebagai `operator.tp2`, buka alamat itu | Halaman 403 | | |
| BB-14 | Cakupan daftar TP-II | Sebagai `operator.tp2`, buka Data veteran | Hanya veteran yang didaftarkan TP-II Bandung | | |
| BB-15 | Cakupan daftar TP-I | Sebagai `operator.tp1`, buka Data veteran | Veteran TP-II Bandung dan Bogor saja, tanpa Surabaya dan Malang | | |
| BB-16 | TP-I membuka data di luar binaan | Sebagai `admin.pusat`, salin alamat veteran milik TP-II Surabaya. Masuk sebagai `operator.tp1`, buka alamat itu | Halaman 403 | | |
| BB-17 | Cakupan Pusat | Sebagai `admin.pusat`, buka Data veteran | Seluruh 41 veteran demo dari empat satuan | | |

## UC-02 Kelola Data Cavet (FR-003, FR-004, FR-005)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-18 | Simpan isian kosong | Sebagai `operator.tp2`, Data cavet, Tambah, klik Simpan tanpa isian | Ringkasan galat di atas formulir dan pesan wajib diisi per kolom | | |
| BB-19 | Format NIK salah | Isi NIK `12345` atau berisi huruf | Pesan NIK harus 16 digit angka | | |
| BB-20 | Tanggal lahir di masa depan | Isi tanggal lahir besok | Pesan tanggal lahir harus sebelum hari ini | | |
| BB-21 | Simpan cavet valid | Isi Cavet A lengkap dengan data fiktif, termasuk usul golongan, lalu Simpan | Pesan berhasil. Status Draft. Tab Riwayat berisi satu baris "Dibuat sebagai Draft" | | |
| BB-22 | NIK ganda yang masih diproses | Tambah cavet baru dengan NIK Cavet A | Ditolak dengan pesan yang menyebut status pendaftaran yang sudah ada | | |
| BB-23 | Daftar cavet | Buka Data cavet | Cavet A tampil dengan status Draft. Pencarian nama atau NIK berjalan | | |
| BB-24 | Ubah cavet Draft | Buka Cavet A, Ubah data, ganti alamat, Simpan | Data tersimpan dan formulir menampilkan data lama saat dibuka | | |
| BB-25 | Hapus cavet Draft | Buat Cavet D, lalu Hapus draft | Muncul dialog konfirmasi. Setelah dikonfirmasi, Cavet D hilang dari daftar dengan pesan berhasil | | |
| BB-26 | Batal hapus | Pada cavet Draft lain, klik Hapus draft lalu Batal di dialog | Cavet tidak terhapus | | |
| BB-27 | Cavet non-Draft tidak bisa diubah atau dihapus | Setelah Cavet A diteruskan (BB-42), buka detailnya | Tombol Ubah data dan Hapus draft tidak tersedia | | |
| BB-28 | Cavet Ditolak hanya baca | Setelah BB-50, buka Cavet C sebagai `operator.tp2` | Catatan penolakan tampil. Tidak ada tombol ubah atau ajukan ulang | | |
| BB-111 | Cari pilihan provinsi | Pada Tambah cavet, klik Provinsi domisili, ketik `jawa` | Daftar hanya berisi Jawa Barat, Jawa Tengah, dan Jawa Timur. Klik salah satu, nama provinsi tampil di kolom | | |
| BB-112 | Pilih dengan keyboard | Pada Kategori pemohon, ketik sebagian nama kategori, tekan panah bawah lalu Enter | Kategori yang disorot terpilih. Formulir tidak terkirim saat Enter ditekan | | |
| BB-113 | Cari usul golongan | Pada Usul golongan, ketik `seroja` | Hanya golongan Seroja yang tampil, dengan judul kelompok SEROJA. Daftar terbuka ke atas dan tidak menutupi tombol Simpan | | |
| BB-114 | Kata kunci tidak cocok | Pada Provinsi domisili, ketik `xyz`, lalu pindah ke kolom lain | Daftar menampilkan "Tidak ada pilihan yang cocok." Setelah pindah kolom, isian kembali ke pilihan sebelumnya | | |
| BB-115 | Pilihan tersimpan saat diubah | Simpan cavet dengan provinsi dan usul golongan terpilih, lalu buka Ubah data | Kolom provinsi dan usul golongan menampilkan pilihan yang tersimpan dan masih bisa dicari ulang | | |

## UC-03 Upload Dokumen Cavet (FR-007)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-29 | Unggah tipe salah | Tab Dokumen Cavet A, pilih jenis, unggah `.docx` | Ditolak: "Berkas harus berupa PDF, JPG, atau PNG." | | |
| BB-30 | Unggah terlalu besar | Unggah berkas sedikit di atas 4 MB | Ditolak: "Ukuran berkas paling besar 4 MB." | | |
| BB-117 | Unggah 2 sampai 4 MB | Unggah PDF berukuran sekitar 3 MB | Tersimpan dengan pesan berhasil | | |
| BB-118 | Unggah jauh di atas batas | Unggah berkas di atas 12 MB | Halaman "Berkas terlalu besar" (kode 413) dengan tautan kembali ke halaman sebelumnya, bukan galat 500 | | |
| BB-31 | Unggah tanpa memilih jenis | Pilih berkas, jenis dokumen dikosongkan | Ditolak: "Pilih jenis dokumen." | | |
| BB-32 | Unggah valid | Unggah satu PDF untuk FV-1 | Pesan berhasil. Baris FV-1 menampilkan nama berkas dan ukuran | | |
| BB-33 | Unggah ulang jenis yang sama | Unggah berkas lain untuk FV-1 | Berkas lama tergantikan, tetap satu baris FV-1 | | |
| BB-34 | Unduh dokumen | Klik nama berkas | Berkas terunduh atau terbuka | | |
| BB-35 | Unduh di luar cakupan | Salin alamat unduh dokumen Cavet A. Masuk sebagai akun yang bukan pemilik cakupan (lihat catatan di bawah tabel) | Halaman 403 | | |

Catatan BB-35: akun demo hanya ada satu per peran dan semuanya berada di jalur TP-II Bandung. Kasus ini sudah diuji otomatis (`test_unduh_hanya_untuk_pengguna_dalam_cakupan`). Untuk uji manual, minta dibuatkan akun uji TP-II Bogor sementara, atau tulis "diuji otomatis" di kolom hasil.

## UC-04 Lihat Data Cavet (FR-008)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-36 | Detail cavet | Buka Cavet A | Tab Data, Dokumen (dengan jumlah), dan Riwayat tampil | | |
| BB-37 | Daftar kosong | Sebagai `operator.tp2`, cari nama yang tidak ada | Pesan data tidak ditemukan, bukan tabel kosong tanpa keterangan | | |
| BB-38 | Alasan TMS tersembunyi | Setelah BB-59, buka Cavet B sebagai `operator.tp2` dan `operator.tp1` | Status Tidak memenuhi syarat tampil, alasan TMS tidak tampil di mana pun | | |
| BB-39 | Alasan TMS untuk Pusat | Buka Cavet B sebagai `admin.pusat` | Alasan TMS tampil | | |

## UC-05 Verifikasi Berkas Cavet, UC-06 Kembalikan, UC-12 Tolak (FR-006, FR-009, FR-010, FR-011, FR-022)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-40 | Tombol terkunci tanpa tanda tangan | Sebagai `operator.tp2`, Cavet A, Buka verifikasi | Tombol Teruskan, Kembalikan, Tolak tidak aktif sebelum kotak tanda tangan atasan dicentang | | |
| BB-41 | Teruskan saat belum lengkap | Centang tanda tangan, klik Teruskan saat dokumen wajib belum lengkap | Ditolak dengan daftar dokumen atau isian yang kurang | | |
| BB-42 | Teruskan ke TP-I | Lengkapi semua dokumen wajib, centang, Teruskan ke TP-I, konfirmasi | Dialog konfirmasi muncul, lalu pesan berhasil. Status Diajukan ke TP-I | | |
| BB-43 | Antrean TP-I | Sebagai `operator.tp1`, buka Verifikasi berkas | Cavet A tampil di antrean | | |
| BB-44 | Kembalikan tanpa catatan | TP-I, Cavet A, centang, Kembalikan dengan catatan kosong | Ditolak dengan pesan catatan wajib diisi | | |
| BB-45 | Kembalikan dengan catatan | Isi catatan, Kembalikan, konfirmasi | Status Dikembalikan. Riwayat mencatat catatan, pelaku, dan batas perbaikan 14 hari kerja | | |
| BB-46 | Tampilan Dikembalikan di TP-II | Sebagai `operator.tp2`, buka Cavet A | Catatan pengembali dan sisa hari kerja tampil | | |
| BB-47 | Ajukan ulang | Perbaiki data bila perlu, lalu Ajukan ulang | Status kembali Diajukan ke TP-I dan riwayat bertambah | | |
| BB-48 | Teruskan ke Pusat tanpa FV-7 | TP-I, Cavet A, centang, Teruskan ke Pusat tanpa memilih berkas FV-7 | Ditolak: "Unggah berita acara litring (FV-7) sebelum meneruskan ke Pusat." | | |
| BB-49 | Teruskan ke Pusat | Unggah FV-7, Teruskan ke Pusat, konfirmasi | Status Diteruskan ke Pusat. FV-7 tampil di tab Dokumen | | |
| BB-50 | Tolak cavet | Buat Cavet C lengkap, Teruskan ke TP-I. Sebagai `operator.tp1`, Tolak dengan catatan | Status Ditolak, catatan tercatat di riwayat | | |
| BB-51 | Lewat batas perbaikan | Kembalikan satu cavet, lalu jalankan `php artisan tinker --execute="App\Models\RiwayatStatusCavet::whereNotNull('batas_perbaikan')->latest('id')->first()->update(['batas_perbaikan'=>'2026-11-02']);"` dan buka cavet itu | Penanda lewat batas tampil. Ajukan ulang tidak tersedia. Tolak masih bisa | | |

## UC-07 Verifikasi Akhir Berkas Cavet (FR-012)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-52 | Antrean verifikasi akhir | Sebagai `admin.pusat`, buka Verifikasi akhir | Cavet A tampil. Tidak ada tombol Kembalikan | | |
| BB-53 | Selesaikan verifikasi akhir | Buka Cavet A, selesaikan verifikasi, konfirmasi | Pesan berhasil. Status Menunggu penetapan | | |

## UC-08 Kelola Hasil Penetapan (FR-013, FR-014)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-54 | Isian penetapan kosong | Penetapan, Cavet A, simpan tanpa isian | Pesan wajib diisi pada hasil, tanggal sidang, dan nomor berita acara | | |
| BB-55 | MS tanpa golongan | Pilih Memenuhi syarat tanpa golongan | Ditolak: "Pilih golongan untuk hasil Memenuhi syarat." | | |
| BB-56 | Penetapan MS | Pilih Memenuhi syarat, golongan, tanggal sidang, nomor berita acara, konfirmasi | Status Memenuhi syarat. NPV terbit dengan format titik dan awalan sesuai kategori atau provinsi domisili | | |
| BB-57 | Data veteran tercipta | Buka Data veteran, cari NPV dari BB-56 | Veteran Cavet A tampil dengan NPV dan golongan yang dipilih | | |
| BB-58 | Penetapan TMS tanpa alasan | Bawa Cavet B sampai Menunggu penetapan, pilih Tidak memenuhi syarat tanpa alasan | Ditolak: "Alasan wajib diisi untuk hasil Tidak memenuhi syarat." | | |
| BB-59 | Penetapan TMS | Isi alasan, konfirmasi | Status Tidak memenuhi syarat. Tidak ada data veteran baru | | |
| BB-60 | Daftar ulang setelah TMS | Sebagai `operator.tp2`, tambah cavet baru dengan NIK Cavet B | Diterima sebagai Draft. Cavet B lama tetap ada | | |

## UC-09 Lihat Data Veteran (FR-015)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-61 | Cari dengan NPV | Data veteran, cari NPV dengan atau tanpa titik | Veteran yang sesuai tampil | | |
| BB-62 | Cari dengan NIK | Cari NIK 16 digit | Veteran yang sesuai tampil | | |
| BB-63 | Baca saja | Buka detail veteran | Tidak ada tombol ubah atau hapus data veteran | | |
| BB-116 | Status di rincian veteran | Buka detail satu veteran hidup dan satu veteran meninggal | Tidak ada lencana di samping nama. Baris Status di bawah NPV menulis Hidup atau Meninggal, dan Tanggal meninggal terisi untuk yang meninggal | | |
| BB-99 | Filter jenis veteran | Data veteran, pilih Jenis veteran Seroja, Terapkan | Hanya veteran Seroja yang tampil. Jumlah "N veteran sesuai filter" sama dengan isi daftar | | |
| BB-100 | Filter provinsi dan status | Pilih Provinsi domisili dan Status Meninggal, Terapkan | Hanya veteran meninggal yang berdomisili di provinsi itu yang tampil | | |
| BB-101 | Pilihan provinsi sesuai cakupan | Sebagai `operator.tp2`, buka pilihan Provinsi domisili | Hanya provinsi domisili veteran dari TP-II Bandung yang tersedia | | |
| BB-102 | Unduh CSV | Dengan filter aktif, pilih Unduh CSV, buka berkas di Excel | Isi sama dengan daftar pada filter itu. NIK 16 digit dan NPV tampil utuh | | |
| BB-103 | Unduh CSV di luar cakupan | Sebagai `operator.tp2`, Unduh CSV tanpa filter | Tidak ada veteran dari TP-II Surabaya atau Malang | | |
| BB-107 | Unduh Excel | Dengan filter aktif, pilih Unduh Excel, buka berkas .xlsx | Isi sama dengan daftar pada filter itu, nomor urut 1, 2, 3, dan seterusnya. NIK 16 digit dan NPV utuh | | |
| BB-108 | Cetak / PDF | Pilih Cetak / PDF, pada dialog cetak pilih Simpan sebagai PDF | Tab baru dengan kop, cakupan, filter, dan waktu cetak. Dialog cetak terbuka otomatis. PDF berisi seluruh baris sesuai filter | | |

## UC-10 Lihat Dashboard (FR-016, SC-05)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-64 | Dashboard Pusat | Sebagai `admin.pusat`, buka Dashboard | Ringkasan per jenis veteran, total, peta Indonesia berwarna, dan daftar cavet per status tampil | | |
| BB-65 | Klik provinsi | Klik Jawa Barat di peta | Panel rincian menampilkan jumlah per jenis veteran untuk Jawa Barat | | |
| BB-66 | Filter hidup dan meninggal | Ganti filter Semua, Hidup, Meninggal | Angka ringkasan, warna peta, dan rincian ikut berubah | | |
| BB-67 | Sebaran memakai domisili | Bandingkan jumlah DKI Jakarta dengan Data veteran (provinsi domisili) | Angka sama walau satuan pendaftarnya TP-II Bandung atau Bogor | | |
| BB-68 | Cakupan TP-II | Sebagai `operator.tp2`, buka Dashboard | Provinsi di luar cakupan berwarna abu-abu tanpa angka | | |
| BB-69 | Cakupan TP-I | Sebagai `operator.tp1`, buka Dashboard | Angka hanya dari veteran TP-II Bandung dan Bogor | | |
| BB-105 | Filter tahun penetapan | Pilih Tahun penetapan 2025, Terapkan | Ubin, warna peta, tabel peringkat, dan rincian hanya menghitung veteran yang ditetapkan tahun 2025. Keterangan menyebut tahunnya | | |
| BB-106 | Gabungan tahun dan status | Dengan tahun 2025 aktif, pilih Meninggal, lalu klik satu provinsi | Tahun tetap terpilih. Angka hanya veteran meninggal yang ditetapkan tahun 2025 | | |

## UC-13 Ajukan Pendaftaran Ahli Waris (FR-018)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-70 | Cari veteran | Sebagai `operator.tp2`, Ajukan ahli waris, cari NPV atau NIK veteran Bandung | Veteran tampil di hasil dengan tombol Pilih | | |
| BB-71 | Cari veteran satuan lain | Cari NIK veteran TP-II Bogor | Pesan tidak ada veteran dengan NPV atau NIK itu di satuan Anda | | |
| BB-72 | Isian ahli waris kosong | Pilih veteran, Simpan sebagai draft tanpa isian | Pesan wajib diisi per kolom | | |
| BB-73 | NIK ahli waris salah | Isi NIK ahli waris `12345` | Pesan NIK harus 16 digit | | |
| BB-74 | Simpan draft | Isi ahli waris pertama, tanggal meninggal dikosongkan, Simpan | Pengajuan tersimpan sebagai Draft dengan satu baris riwayat | | |
| BB-75 | Pengajuan aktif ganda | Ajukan lagi untuk veteran yang sama | Ditolak karena masih ada pengajuan aktif | | |
| BB-76 | Tambah dan lepas ahli waris | Di detail pengajuan, Tambah ahli waris kedua, lalu Lepas salah satu | Daftar ahli waris berubah sesuai aksi, dengan dialog konfirmasi saat melepas | | |
| BB-77 | NIK ahli waris sama dengan veteran | Tambah ahli waris dengan NIK veteran itu sendiri | Ditolak dengan pesan yang jelas | | |
| BB-78 | Tanggal meninggal di masa depan | Isi tanggal meninggal besok | Ditolak | | |
| BB-79 | Unggah dokumen ahli waris | Unggah Surat kematian, KK, KEP veteran, Dokumen Tundayatu | Keempatnya tampil di tabel Dokumen | | |

## UC-14 Verifikasi Pengajuan Ahli Waris (FR-019, FR-022)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-80 | Teruskan saat belum lengkap | Pada pengajuan tanpa tanggal meninggal, centang, Teruskan ke TP-I | Ditolak dengan daftar kekurangan, termasuk tanggal meninggal | | |
| BB-81 | Teruskan ke TP-I | Lengkapi, centang, Teruskan ke TP-I, konfirmasi | Status Diajukan ke TP-I, pesan berhasil | | |
| BB-82 | Antrean TP-I | Sebagai `operator.tp1`, buka Verifikasi ahli waris | Pengajuan tampil di antrean | | |
| BB-83 | Kembalikan tanpa catatan | Centang, Kembalikan dengan catatan kosong | Ditolak, catatan wajib diisi | | |
| BB-84 | Kembalikan dengan catatan | Isi catatan, Kembalikan | Status Dikembalikan. Catatan dan batas perbaikan tampil di sisi TP-II | | |
| BB-85 | Ajukan ulang | Sebagai `operator.tp2`, Ajukan ulang | Status kembali Diajukan ke TP-I | | |
| BB-86 | Teruskan ke Pusat | Sebagai `operator.tp1`, centang, Teruskan ke Pusat | Status Diteruskan ke Pusat | | |
| BB-87 | Tolak pengajuan | Pada pengajuan lain, Tolak dengan catatan | Status Ditolak, catatan tercatat. Veteran itu boleh diajukan lagi | | |
| BB-104 | Ringkasan pengajuan | Buka Verifikasi ahli waris sebagai `operator.tp2`, lalu Penetapan ahli waris sebagai `admin.pusat` | Ubin Total, Dalam proses, Disetujui, Ditolak tampil. Angka TP hanya dari satuan dalam cakupan, angka Pusat dari semua satuan | | |

## UC-15 Tetapkan Pengajuan Ahli Waris (FR-020)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-88 | Antrean penetapan | Sebagai `admin.pusat`, buka Penetapan ahli waris | Pengajuan dari BB-86 tampil | | |
| BB-89 | Setujui | Buka pengajuan, Setujui pengajuan, konfirmasi | Status Disetujui. Pesan "Status veteran tercatat meninggal." | | |
| BB-90 | Veteran tercatat meninggal | Buka data veteran itu | Status meninggal dengan tanggal dari pengajuan. Ahli waris yang disetujui tampil | | |
| BB-91 | Dashboard ikut berubah | Dashboard, filter Meninggal | Jumlah meninggal bertambah satu | | |
| BB-92 | Pengajuan baru setelah disetujui | Sebagai `operator.tp2`, ajukan lagi untuk veteran itu | Ditolak (lihat Q-19) | | |
| BB-93 | Tolak tanpa alasan | Bawa pengajuan lain sampai Pusat, Tolak pengajuan dengan alasan kosong | Ditolak, alasan wajib diisi | | |
| BB-94 | Tolak dengan alasan | Isi alasan, konfirmasi | Status Ditolak. Data veteran tidak berubah (masih hidup) | | |
| BB-95 | Alasan penolakan Pusat tersembunyi | Buka pengajuan BB-94 sebagai `operator.tp2` dan `operator.tp1` | Status Ditolak tampil, alasan Pusat tidak tampil. Sebagai `admin.pusat`, alasan tampil | | |

## Riwayat status (FR-021, SC-06)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-96 | Riwayat cavet lengkap | Buka tab Riwayat Cavet A setelah BB-56 | Satu baris per perpindahan: Draft, Diajukan ke TP-I, Dikembalikan, Diajukan ke TP-I, Diteruskan ke Pusat, Menunggu penetapan, Memenuhi syarat. Setiap baris memuat pelaku dan waktu | | |
| BB-97 | Riwayat ahli waris lengkap | Buka Riwayat status pengajuan BB-89 | Satu baris per perpindahan dengan pelaku, waktu, dan catatan bila ada | | |
| BB-98 | Riwayat tidak dapat diubah | Periksa layar riwayat | Tidak ada tombol ubah atau hapus riwayat | | |

## Di luar cakupan pengujian ini

- **UC-11 Kelola Akun Operator (FR-017)** belum dibangun. Akun dibuat lewat seeder sesuai PRD.
- **Dua penetapan bersamaan tanpa NPV ganda (FR-014)** sulit diuji manual. Sudah diuji otomatis (`test_nomor_urut_npv_berjalan_per_awalan` dan indeks unik NPV di basis data).

## Rekap

| Use case | Jumlah kasus | Berhasil | Gagal |
|---|---|---|---|
| UC-01 Login | 12 | | |
| Pembatasan akses | 7 | | |
| UC-02 Kelola Data Cavet | 16 | | |
| UC-03 Upload Dokumen Cavet | 9 | | |
| UC-04 Lihat Data Cavet | 4 | | |
| UC-05, UC-06, UC-12 Verifikasi Berkas Cavet | 12 | | |
| UC-07 Verifikasi Akhir | 2 | | |
| UC-08 Kelola Hasil Penetapan | 7 | | |
| UC-09 Lihat Data Veteran | 11 | | |
| UC-10 Lihat Dashboard | 8 | | |
| UC-13 Ajukan Ahli Waris | 10 | | |
| UC-14 Verifikasi Ahli Waris | 9 | | |
| UC-15 Tetapkan Ahli Waris | 8 | | |
| Riwayat status | 3 | | |
| **Total** | **118** | | |

## Temuan

| No kasus | Uraian masalah | Tangkapan layar | Tindak lanjut |
|---|---|---|---|
| | | | |
