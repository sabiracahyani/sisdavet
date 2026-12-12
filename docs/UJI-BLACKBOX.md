# Tabel Uji Black Box SISDAVET

Pengujian black box per use case (PRD SC-01). Setiap kasus mengacu ke kriteria penerimaan FR di `docs/PRD.md`.

Isi kolom **Hasil sebenarnya** dengan apa yang benar-benar tampil, dan kolom **Status** dengan **Berhasil** atau **Gagal**. Hasil dicatat apa adanya, termasuk yang gagal. Untuk kasus yang gagal, simpan tangkapan layar dan catat nomornya di bagian Temuan.

Tanggal uji: 12 Desember 2026.  Penguji: skrip uji semi-otomatis (klien HTTP Python yang berlaku seperti browser tanpa JavaScript) dijalankan bersama Claude Code, hasil diperiksa penulis. Kasus yang bergantung pada JavaScript, dialog, atau aplikasi lain dikosongkan statusnya sampai diuji manual di browser.  Lingkungan: lokal (`php artisan serve --port=8123`), basis data pengembangan Neon setelah `migrate:fresh --seed`.

Bukti uji (halaman HTML, berkas CSV dan Excel hasil unduh, dan `hasil.json`) disimpan di luar repositori pada folder `sisdavet-bukti-uji`. Data uji tambahan di luar daftar persiapan: Cavet E `3273000000000005` (untuk BB-51) dan pengajuan ahli waris untuk Veteran Contoh 01, 02, 04, dan 06.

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
| BB-01 | Masuk dengan akun benar | Isi `operator.tp2` dan `demo12345`, klik Masuk | Masuk ke Dashboard. Nama dan peran tampil di kanan atas | Dialihkan ke /dashboard. Kepala halaman: "Menu Sistem Informasi Terpusat Data Veteran SISDAVET Operator TP-II Demo Operator TP-II, TP-II Bandung (contoh) Keluar". | Berhasil |
| BB-02 | Masuk sebagai tiap peran | Ulangi BB-01 dengan `operator.tp1` dan `admin.pusat` | Masing-masing masuk ke Dashboard dengan menu sesuai perannya | operator.tp1: dashboard, menu Dashboard, Data cavet, Verifikasi berkas, Data veteran, Verifikasi ahli waris. admin.pusat: dashboard, menu Dashboard, Data cavet, Verifikasi akhir, Penetapan, Data veteran, Penetapan ahli waris. | Berhasil |
| BB-03 | Kata sandi salah | Isi `operator.tp2` dengan kata sandi `salah123` | Tetap di halaman masuk dengan pesan "Username atau kata sandi salah." | Tetap di /masuk. Pesan: "Username atau kata sandi salah.". | Berhasil |
| BB-04 | Username tidak dikenal | Isi username `tidak.ada` | Pesan yang sama dengan BB-03, tidak membocorkan bahwa akun tidak ada | Tetap di /masuk. Pesan: "Username atau kata sandi salah.". | Berhasil |
| BB-05 | Isian kosong | Klik Masuk tanpa mengisi apa pun | Pesan wajib diisi pada username dan kata sandi | Username: "Username wajib diisi.". Kata sandi: "Kata sandi wajib diisi.". | Berhasil |
| BB-06 | Percobaan berulang | Salah kata sandi 6 kali berturut-turut | Muncul pesan "Terlalu banyak percobaan masuk. Coba lagi dalam ... detik." | Percobaan 1 sampai 5: "Username atau kata sandi salah.". Percobaan ke-6: "Terlalu banyak percobaan masuk. Coba lagi dalam 50 detik.". | Berhasil |
| BB-07 | Akun nonaktif | Jalankan `php artisan tinker --execute="App\Models\Pengguna::where('username','operator.tp1')->update(['aktif'=>false]);"`, lalu masuk sebagai `operator.tp1`. Setelah selesai, kembalikan dengan `'aktif'=>true` | Ditolak dengan pesan "Akun ini nonaktif. Hubungi Admin Pusat untuk mengaktifkannya." | Pesan: "Akun ini nonaktif. Hubungi Admin Pusat untuk mengaktifkannya.". Setelah diaktifkan lagi, operator.tp1 bisa masuk: ya. | Berhasil |
| BB-08 | Halaman tanpa login | Keluar, lalu buka `http://127.0.0.1:8000/cavet` langsung | Dialihkan ke halaman masuk | Membuka /cavet tanpa login: 302 lalu dialihkan ke /masuk. | Berhasil |
| BB-09 | Tidak ada registrasi publik | Periksa halaman masuk | Tidak ada tautan daftar akun atau lupa kata sandi | Tautan di halaman masuk: 0 (tidak ada); tidak ada tautan daftar akun atau lupa kata sandi. Kalimat keterangan meminta menghubungi Admin Pusat bila lupa kata sandi. /register dan /forgot-password: 404 dan 404. | Berhasil |
| BB-10 | Keluar | Klik Keluar | Kembali ke halaman masuk. Membuka `/dashboard` setelahnya dialihkan ke halaman masuk | Setelah Keluar: /masuk. Membuka /dashboard setelahnya: /masuk. | Berhasil |
| BB-109 | Tampilkan kata sandi | Di halaman masuk, ketik kata sandi, klik ikon mata di ujung kanan kolom | Kata sandi terlihat sebagai teks dan ikon berubah menjadi mata dicoret. Klik lagi, kata sandi kembali tersembunyi | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |
| BB-110 | Masuk saat kata sandi terlihat | Tampilkan kata sandi dengan ikon mata, lalu klik Masuk dengan akun benar | Masuk ke Dashboard seperti BB-01 | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |

## Pembatasan akses menurut peran dan satuan (FR-002, SC-04)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-11 | Menu sesuai peran | Bandingkan menu ketiga akun | Semua peran: Dashboard, Data cavet, Data veteran. TP-II: Verifikasi berkas, Ajukan ahli waris, Verifikasi ahli waris. TP-I: Verifikasi berkas, Verifikasi ahli waris. Pusat: Verifikasi akhir, Penetapan, Penetapan ahli waris | operator.tp2: Dashboard, Data cavet, Verifikasi berkas, Data veteran, Ajukan ahli waris, Verifikasi ahli waris. operator.tp1: Dashboard, Data cavet, Verifikasi berkas, Data veteran, Verifikasi ahli waris. admin.pusat: Dashboard, Data cavet, Verifikasi akhir, Penetapan, Data veteran, Penetapan ahli waris. | Berhasil |
| BB-12 | Fitur di luar peran diakses langsung | Sebagai `operator.tp1`, buka `http://127.0.0.1:8000/verifikasi-akhir` | Halaman 403 berbahasa Indonesia | Status 403. Isi halaman: "Akses ditolak / SISDAVET Sistem Informasi Terpusat Data Veteran SISDAVET Kode 403 Akses ditolak Halaman ini tidak tersedia untuk peran atau satuan Anda. Bila An". | Berhasil |
| BB-13 | TP-II membuka veteran satuan lain | Sebagai `admin.pusat`, buka satu veteran milik TP-II Bogor di Data veteran dan salin alamatnya (misalnya `/veteran/15`). Masuk sebagai `operator.tp2`, buka alamat itu | Halaman 403 | /veteran/19 (TP-II Bogor (contoh)): admin.pusat 200, operator.tp2 403. Isi halaman operator.tp2: "Akses ditolak / SISDAVET Sistem Informasi Terpusat Data Veteran SISDAVET Kode 403 Akses ditolak Halaman ini tidak tersed". | Berhasil |
| BB-14 | Cakupan daftar TP-II | Sebagai `operator.tp2`, buka Data veteran | Hanya veteran yang didaftarkan TP-II Bandung | 12 veteran, satuan pendaftar: TP-II Bandung (contoh). | Berhasil |
| BB-15 | Cakupan daftar TP-I | Sebagai `operator.tp1`, buka Data veteran | Veteran TP-II Bandung dan Bogor saja, tanpa Surabaya dan Malang | 22 veteran, satuan pendaftar: TP-II Bandung (contoh), TP-II Bogor (contoh). | Berhasil |
| BB-16 | TP-I membuka data di luar binaan | Sebagai `admin.pusat`, salin alamat veteran milik TP-II Surabaya. Masuk sebagai `operator.tp1`, buka alamat itu | Halaman 403 | /veteran/26 (TP-II Surabaya (contoh)): admin.pusat 200, operator.tp1 403. Isi halaman operator.tp1: "Akses ditolak / SISDAVET Sistem Informasi Terpusat Data Veteran SISDAVET Kode 403 Akses ditolak Halaman ini tidak tersed". | Berhasil |
| BB-17 | Cakupan Pusat | Sebagai `admin.pusat`, buka Data veteran | Seluruh 41 veteran demo dari empat satuan | 41 veteran, satuan pendaftar: TP-II Bandung (contoh), TP-II Bogor (contoh), TP-II Malang (contoh), TP-II Surabaya (contoh). | Berhasil |

## UC-02 Kelola Data Cavet (FR-003, FR-004, FR-005)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-18 | Simpan isian kosong | Sebagai `operator.tp2`, Data cavet, Tambah, klik Simpan tanpa isian | Ringkasan galat di atas formulir dan pesan wajib diisi per kolom | Kembali ke formulir. Ringkasan galat: "Data belum tersimpan. Periksa 8 isian yang ditandai di bawah.". Pesan per kolom (8): NIK wajib diisi.; Nama lengkap wajib diisi.; Tempat lahir wajib diisi.; Tanggal lahir wajib diisi.; Jenis kelamin wajib diisi.; Kategori pemohon wajib diisi.; Alamat wajib diisi.; Provinsi domisili wajib diisi. | Berhasil |
| BB-19 | Format NIK salah | Isi NIK `12345` atau berisi huruf | Pesan NIK harus 16 digit angka | NIK 12345: "NIK harus 16 digit angka."; NIK 32730000000000AB: "NIK harus 16 digit angka.". | Berhasil |
| BB-20 | Tanggal lahir di masa depan | Isi tanggal lahir besok | Pesan tanggal lahir harus sebelum hari ini | Tanggal 2026-12-13: "Tanggal lahir harus sebelum hari ini.". | Berhasil |
| BB-21 | Simpan cavet valid | Isi Cavet A lengkap dengan data fiktif, termasuk usul golongan, lalu Simpan | Pesan berhasil. Status Draft. Tab Riwayat berisi satu baris "Dibuat sebagai Draft" | Dialihkan ke /cavet/43?tab=dokumen. Pesan: "Cavet Cavet A Fiktif tersimpan sebagai draft. Lanjutkan dengan mengunggah dokumen." Status di kepala detail: Draft. Tab Riwayat berisi 1 baris: "Didaftarkan sebagai Draft, Operator TP-II Demo, TP-II Bandung (contoh)". Teks antarmuka berbunyi "Didaftarkan sebagai", bukan "Dibuat sebagai"; maknanya sama. | Berhasil |
| BB-22 | NIK ganda yang masih diproses | Tambah cavet baru dengan NIK Cavet A | Ditolak dengan pesan yang menyebut status pendaftaran yang sudah ada | Ditolak. Pesan NIK: "NIK ini sudah terdaftar dengan status Draft. Pendaftaran baru hanya bisa bila pendaftaran sebelumnya berstatus Tidak memenuhi syarat atau Ditolak.". | Berhasil |
| BB-23 | Daftar cavet | Buka Data cavet | Cavet A tampil dengan status Draft. Pencarian nama atau NIK berjalan | Baris di daftar: "Cavet A Fiktif 3273000000000001 TP-II Bandung (contoh) Draft Lihat Cavet A Fiktif Ubah Cavet A Fiktif". Cari nama: tampil; cari NIK: tampil. | Berhasil |
| BB-24 | Ubah cavet Draft | Buka Cavet A, Ubah data, ganti alamat, Simpan | Data tersimpan dan formulir menampilkan data lama saat dibuka | Pesan: "Perubahan data cavet Cavet A Fiktif tersimpan." Saat Ubah data dibuka lagi, kolom alamat berisi data tersimpan "Jl. Contoh Baru No. 2, Bandung". | Berhasil |
| BB-25 | Hapus cavet Draft | Buat Cavet D, lalu Hapus draft | Muncul dialog konfirmasi. Setelah dikonfirmasi, Cavet D hilang dari daftar dengan pesan berhasil | Bagian server: dialog hapus tersedia di halaman; setelah Hapus dikirim, dialihkan ke /cavet, pesan "Draft cavet Cavet D Fiktif dihapus.", Cavet D tidak ada lagi di daftar. Dialog konfirmasi dibuka JavaScript. Menunggu uji manual di browser. | |
| BB-26 | Batal hapus | Pada cavet Draft lain, klik Hapus draft lalu Batal di dialog | Cavet tidak terhapus | Tombol Batal ada di dialog hapus; perilakunya bergantung JavaScript. Menunggu uji manual di browser. | |
| BB-27 | Cavet non-Draft tidak bisa diubah atau dihapus | Setelah Cavet A diteruskan (BB-42), buka detailnya | Tombol Ubah data dan Hapus draft tidak tersedia | Detail Cavet A berstatus Diajukan ke TP-I: tombol Ubah data tidak ada, Hapus draft tidak ada. GET /cavet/43/ubah: 403. | Berhasil |
| BB-28 | Cavet Ditolak hanya baca | Setelah BB-50, buka Cavet C sebagai `operator.tp2` | Catatan penolakan tampil. Tidak ada tombol ubah atau ajukan ulang | Catatan penolakan tampil di detail: ya. Tombol ubah atau ajukan ulang: tidak ada. GET ubah: 403. | Berhasil |
| BB-111 | Cari pilihan provinsi | Pada Tambah cavet, klik Provinsi domisili, ketik `jawa` | Daftar hanya berisi Jawa Barat, Jawa Tengah, dan Jawa Timur. Klik salah satu, nama provinsi tampil di kolom | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |
| BB-112 | Pilih dengan keyboard | Pada Kategori pemohon, ketik sebagian nama kategori, tekan panah bawah lalu Enter | Kategori yang disorot terpilih. Formulir tidak terkirim saat Enter ditekan | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |
| BB-113 | Cari usul golongan | Pada Usul golongan, ketik `seroja` | Hanya golongan Seroja yang tampil, dengan judul kelompok SEROJA. Daftar terbuka ke atas dan tidak menutupi tombol Simpan | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |
| BB-114 | Kata kunci tidak cocok | Pada Provinsi domisili, ketik `xyz`, lalu pindah ke kolom lain | Daftar menampilkan "Tidak ada pilihan yang cocok." Setelah pindah kolom, isian kembali ke pilihan sebelumnya | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |
| BB-115 | Pilihan tersimpan saat diubah | Simpan cavet dengan provinsi dan usul golongan terpilih, lalu buka Ubah data | Kolom provinsi dan usul golongan menampilkan pilihan yang tersimpan dan masih bisa dicari ulang | Bagian server: opsi tersimpan terpilih, provinsi ('12', 'JAWA BARAT'), usul golongan ('1', 'Golongan A (PKRI)'), kotak pencarian (data-cari) terpasang. Mencari ulang di kolom: menunggu uji manual di browser. | |

## UC-03 Upload Dokumen Cavet (FR-007)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-29 | Unggah tipe salah | Tab Dokumen Cavet A, pilih jenis, unggah `.docx` | Ditolak: "Berkas harus berupa PDF, JPG, atau PNG." | surat.docx: "Berkas harus berupa PDF, JPG, atau PNG.". | Berhasil |
| BB-30 | Unggah terlalu besar | Unggah berkas sedikit di atas 4 MB | Ditolak: "Ukuran berkas paling besar 4 MB." | PDF 4.10 MB: "Ukuran berkas paling besar 4 MB.". | Berhasil |
| BB-117 | Unggah 2 sampai 4 MB | Unggah PDF berukuran sekitar 3 MB | Tersimpan dengan pesan berhasil | PDF 3,00 MB. Pesan: "Dokumen FV-1 tersimpan.". Baris: ['FV-1 Wajib fv1-3mb.pdf 3,0 MB Unduh FV-1']. | Berhasil |
| BB-118 | Unggah jauh di atas batas | Unggah berkas di atas 12 MB | Halaman "Berkas terlalu besar" (kode 413) dengan tautan kembali ke halaman sebelumnya, bukan galat 500 | PDF 13 MB: kode 413, judul "Berkas terlalu besar" tampil, tautan kembali [('/cavet/43?tab=dokumen', 'Kembali ke halaman sebelumnya'), ('/dashboard', 'Kembali ke dashboard')]. | Berhasil |
| BB-31 | Unggah tanpa memilih jenis | Pilih berkas, jenis dokumen dikosongkan | Ditolak: "Pilih jenis dokumen." | Jenis kosong: "Pilih jenis dokumen.". | Berhasil |
| BB-32 | Unggah valid | Unggah satu PDF untuk FV-1 | Pesan berhasil. Baris FV-1 menampilkan nama berkas dan ukuran | Pesan: "Dokumen FV-1 tersimpan.". Baris FV-1: ['FV-1 Wajib fv1-ktp.pdf 150 KB Unduh FV-1']. | Berhasil |
| BB-33 | Unggah ulang jenis yang sama | Unggah berkas lain untuk FV-1 | Berkas lama tergantikan, tetap satu baris FV-1 | Pesan: "Dokumen FV-1 tersimpan.". Jumlah baris FV-1: 1. Baris: ['FV-1 Wajib fv1-ktp-baru.pdf 80 KB Unduh FV-1']. | Berhasil |
| BB-34 | Unduh dokumen | Klik nama berkas | Berkas terunduh atau terbuka | GET /cavet/43/dokumen/1: 200, application/pdf, attachment; filename=fv1-ktp-baru.pdf, 81920 byte, isi sama dengan berkas pengganti. | Berhasil |
| BB-35 | Unduh di luar cakupan | Salin alamat unduh dokumen Cavet A. Masuk sebagai akun yang bukan pemilik cakupan (lihat catatan di bawah tabel) | Halaman 403 | Diuji otomatis karena akun demo hanya ada di jalur TP-II Bandung: test_unduh_hanya_untuk_pengguna_dalam_cakupan lulus pada php artisan test 12 Desember 2026 (94 dari 94 test lulus). Test itu memeriksa unduh dokumen cavet oleh akun di luar cakupan mendapat 403. | Berhasil |

Catatan BB-35: akun demo hanya ada satu per peran dan semuanya berada di jalur TP-II Bandung. Kasus ini sudah diuji otomatis (`test_unduh_hanya_untuk_pengguna_dalam_cakupan`). Untuk uji manual, minta dibuatkan akun uji TP-II Bogor sementara, atau tulis "diuji otomatis" di kolom hasil.

## UC-04 Lihat Data Cavet (FR-008)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-36 | Detail cavet | Buka Cavet A | Tab Data, Dokumen (dengan jumlah), dan Riwayat tampil | Tab: Data, Dokumen (0), Riwayat. | Berhasil |
| BB-37 | Daftar kosong | Sebagai `operator.tp2`, cari nama yang tidak ada | Pesan data tidak ditemukan, bukan tabel kosong tanpa keterangan | Pesan: "Tidak ada cavet yang cocok dengan "Nama Yang Tidak Ada".". | Berhasil |
| BB-38 | Alasan TMS tersembunyi | Setelah BB-59, buka Cavet B sebagai `operator.tp2` dan `operator.tp1` | Status Tidak memenuhi syarat tampil, alasan TMS tidak tampil di mana pun | operator.tp2: status Tidak memenuhi syarat tampil, alasan TMS muncul di tidak ada halaman (diperiksa detail, tab Dokumen, tab Riwayat, daftar, dashboard, halaman verifikasi); operator.tp1: status Tidak memenuhi syarat tampil, alasan TMS muncul di tidak ada halaman (diperiksa detail, tab Dokumen, tab Riwayat, daftar, dashboard, halaman verifikasi). | Berhasil |
| BB-39 | Alasan TMS untuk Pusat | Buka Cavet B sebagai `admin.pusat` | Alasan TMS tampil | admin.pusat: alasan TMS tampil di ['/cavet/45']. | Berhasil |

## UC-05 Verifikasi Berkas Cavet, UC-06 Kembalikan, UC-12 Tolak (FR-006, FR-009, FR-010, FR-011, FR-022)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-40 | Tombol terkunci tanpa tanda tangan | Sebagai `operator.tp2`, Cavet A, Buka verifikasi | Tombol Teruskan, Kembalikan, Tolak tidak aktif sebelum kotak tanda tangan atasan dicentang | Bagian server: saat halaman dibuka, tombol Teruskan ke TP-I, Kembalikan ke pemohon, dan Tolak berkas berstatus disabled. Tolak dikirim langsung tanpa centang ditolak server: "Keputusan belum tersimpan. Centang tanda tangan atasan pada berkas fisik terlebih dahulu." Status tidak berubah. Perilaku tombol aktif setelah dicentang perlu dicoba manual di browser. | |
| BB-41 | Teruskan saat belum lengkap | Centang tanda tangan, klik Teruskan saat dokumen wajib belum lengkap | Ditolak dengan daftar dokumen atau isian yang kurang | Daftar kekurangan tampil: "Dokumen wajib belum diunggah: FV-2, Fotokopi surat perintah, SKCK, Fotokopi KTP, Fotokopi KK, Pas foto 4x6 (3 lembar)." Tombol Teruskan nonaktif. Teruskan dikirim langsung dengan centang ditolak server: "Keputusan belum tersimpan. Dokumen wajib belum diunggah: ...". Status tidak berubah (riwayat tidak bertambah). | Berhasil |
| BB-42 | Teruskan ke TP-I | Lengkapi semua dokumen wajib, centang, Teruskan ke TP-I, konfirmasi | Dialog konfirmasi muncul, lalu pesan berhasil. Status Diajukan ke TP-I | Setelah dokumen wajib lengkap: pesan "Cavet Cavet A Fiktif berhasil diteruskan ke TP-I." Riwayat mencatat Draft menjadi Diajukan ke TP-I. Munculnya dialog konfirmasi: menunggu uji manual di browser. | |
| BB-43 | Antrean TP-I | Sebagai `operator.tp1`, buka Verifikasi berkas | Cavet A tampil di antrean | Antrean TP-I memuat Cavet A Fiktif: ya. | Berhasil |
| BB-44 | Kembalikan tanpa catatan | TP-I, Cavet A, centang, Kembalikan dengan catatan kosong | Ditolak dengan pesan catatan wajib diisi | Pesan pada kolom catatan: "Catatan wajib diisi." Dialog Kembalikan terbuka lagi. Status tidak berubah (riwayat tidak bertambah). | Berhasil |
| BB-45 | Kembalikan dengan catatan | Isi catatan, Kembalikan, konfirmasi | Status Dikembalikan. Riwayat mencatat catatan, pelaku, dan batas perbaikan 14 hari kerja | Pesan: "Berkas Cavet A Fiktif dikembalikan ke TP-II. Batas perbaikan 31 Desember 2026." Riwayat: "Diajukan ke TP-I menjadi Dikembalikan, Operator TP-I Demo, TP-I Jawa Barat (contoh), Catatan: Lengkapi riwayat perjuangan dengan nama satuan. Batas perbaikan: 31 Desember 2026". Dikembalikan Sabtu 12 Desember 2026; 14 hari kerja Senin sampai Jumat jatuh pada Kamis 31 Desember 2026. | Berhasil |
| BB-46 | Tampilan Dikembalikan di TP-II | Sebagai `operator.tp2`, buka Cavet A | Catatan pengembali dan sisa hari kerja tampil | Cuplikan: " waris Data cavet / Cavet A Fiktif Cavet A Fiktif Dikembalikan NIK 3273000000000001, TP-II Bandung (contoh) Buka verifikasi Ubah data Berkas dikembalikan untuk diperbaiki. Sisa 14 hari kerja Catatan: Lengkapi riwayat perjuangan dengan nama satuan. Batas perbaikan Kamis, 31 Desember 2026 (14 hari kerja sejak 12 Desember 2026). Data Dokumen (7) Riwayat Data pribadi NIK 3273000000000001 Nama lengkap ". | Berhasil |
| BB-47 | Ajukan ulang | Perbaiki data bila perlu, lalu Ajukan ulang | Status kembali Diajukan ke TP-I dan riwayat bertambah | Pesan: "Perbaikan cavet Cavet A Fiktif berhasil diajukan ulang ke TP-I." Riwayat bertambah dari 3 menjadi 4 baris, baris baru Dikembalikan menjadi Diajukan ke TP-I. | Berhasil |
| BB-48 | Teruskan ke Pusat tanpa FV-7 | TP-I, Cavet A, centang, Teruskan ke Pusat tanpa memilih berkas FV-7 | Ditolak: "Unggah berita acara litring (FV-7) sebelum meneruskan ke Pusat." | Pesan: "Unggah berita acara litring (FV-7) sebelum meneruskan ke Pusat." Status tidak berubah (riwayat tidak bertambah). | Berhasil |
| BB-49 | Teruskan ke Pusat | Unggah FV-7, Teruskan ke Pusat, konfirmasi | Status Diteruskan ke Pusat. FV-7 tampil di tab Dokumen | Pesan: "Cavet Cavet A Fiktif berhasil diteruskan ke Pusat." Status di basis data: DITERUSKAN_KE_PUSAT. Tab Dokumen: "FV-7, Diunggah TP-I, fv7-litring.pdf, 39 KB, Unduh". Riwayat Cavet A (urut lama ke baru): Draft; Draft menjadi Diajukan ke TP-I; Diajukan ke TP-I menjadi Dikembalikan; Dikembalikan menjadi Diajukan ke TP-I; Diajukan ke TP-I menjadi Diteruskan ke Pusat. | Berhasil |
| BB-50 | Tolak cavet | Buat Cavet C lengkap, Teruskan ke TP-I. Sebagai `operator.tp1`, Tolak dengan catatan | Status Ditolak, catatan tercatat di riwayat | Pesan: "Berkas Cavet C Fiktif ditolak." Status di basis data: DITOLAK. Riwayat: "Diajukan ke TP-I menjadi Ditolak, Operator TP-I Demo, Catatan: Surat perintah tidak dapat dibaca dan saksi tidak sesuai.". | Berhasil |
| BB-51 | Lewat batas perbaikan | Kembalikan satu cavet, lalu jalankan `php artisan tinker --execute="App\Models\RiwayatStatusCavet::whereNotNull('batas_perbaikan')->latest('id')->first()->update(['batas_perbaikan'=>'2026-11-02']);"` dan buka cavet itu | Penanda lewat batas tampil. Ajukan ulang tidak tersedia. Tolak masih bisa | Cavet E dikembalikan, batas perbaikan diubah ke 2 November 2026 lewat tinker. Detail TP-II menampilkan penanda "Lewat batas" dan teks "Batas sudah terlampaui. Berkas tidak dapat diajukan ulang dan dapat ditolak oleh TP-II atau TP-I." Tombol Ajukan ulang tidak ada; dikirim langsung ditolak server: "Batas perbaikan 2 November 2026 sudah terlampaui. Berkas tidak dapat diajukan ulang." Status tetap DIKEMBALIKAN. Tombol Tolak tersedia di TP-I. Catatan: teks "(14 hari kerja sejak 12 Desember 2026)" di samping tanggal 2 November muncul karena hanya tanggal batas yang diubah lewat tinker, bukan galat aplikasi. Tombol Ubah data masih tampil setelah lewat batas (lihat temuan). | Berhasil |

## UC-07 Verifikasi Akhir Berkas Cavet (FR-012)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-52 | Antrean verifikasi akhir | Sebagai `admin.pusat`, buka Verifikasi akhir | Cavet A tampil. Tidak ada tombol Kembalikan | Antrean memuat Cavet A Fiktif: ya. Tombol Kembalikan di halaman verifikasi akhir: tidak ada. | Berhasil |
| BB-53 | Selesaikan verifikasi akhir | Buka Cavet A, selesaikan verifikasi, konfirmasi | Pesan berhasil. Status Menunggu penetapan | Pesan: "Verifikasi akhir cavet Cavet A Fiktif selesai. Berkas menunggu penetapan sidang.". Status di basis data: MENUNGGU_PENETAPAN. | Berhasil |

## UC-08 Kelola Hasil Penetapan (FR-013, FR-014)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-54 | Isian penetapan kosong | Penetapan, Cavet A, simpan tanpa isian | Pesan wajib diisi pada hasil, tanggal sidang, dan nomor berita acara | Pesan: {'hasil': 'Pilih hasil sidang.', 'tanggal_sidang': 'Tanggal sidang wajib diisi.', 'nomor_berita_acara': 'Nomor berita acara wajib diisi.'}. | Berhasil |
| BB-55 | MS tanpa golongan | Pilih Memenuhi syarat tanpa golongan | Ditolak: "Pilih golongan untuk hasil Memenuhi syarat." | Pesan: "Pilih golongan untuk hasil Memenuhi syarat.". | Berhasil |
| BB-56 | Penetapan MS | Pilih Memenuhi syarat, golongan, tanggal sidang, nomor berita acara, konfirmasi | Status Memenuhi syarat. NPV terbit dengan format titik dan awalan sesuai kategori atau provinsi domisili | Pesan: "Cavet Cavet A Fiktif ditetapkan Memenuhi syarat. NPV 09.000.015 terbit.". Status: MS. NPV tersimpan: 09000015 (awalan 09 = kode wilayah JAWA BARAT, kategori Umum). Format tampil di halaman: ['09.000.015']. Golongan veteran: Golongan C. | Berhasil |
| BB-57 | Data veteran tercipta | Buka Data veteran, cari NPV dari BB-56 | Veteran Cavet A tampil dengan NPV dan golongan yang dipilih | Pencarian NPV 09000015: "Cavet A Fiktif NIK 3273000000000001 09.000.015 PKRI Golongan C JAWA BARAT TP-II Bandung (contoh) Hidup Lihat Cavet A Fiktif". | Berhasil |
| BB-58 | Penetapan TMS tanpa alasan | Bawa Cavet B sampai Menunggu penetapan, pilih Tidak memenuhi syarat tanpa alasan | Ditolak: "Alasan wajib diisi untuk hasil Tidak memenuhi syarat." | Pesan: "Alasan wajib diisi untuk hasil Tidak memenuhi syarat.". Status tetap Menunggu penetapan. | Berhasil |
| BB-59 | Penetapan TMS | Isi alasan, konfirmasi | Status Tidak memenuhi syarat. Tidak ada data veteran baru | Pesan: "Cavet Cavet B Fiktif ditetapkan Tidak memenuhi syarat.". Status: TMS. Jumlah veteran 42 sebelum dan 42 sesudah. Data veteran Cavet B: tidak ada. | Berhasil |
| BB-60 | Daftar ulang setelah TMS | Sebagai `operator.tp2`, tambah cavet baru dengan NIK Cavet B | Diterima sebagai Draft. Cavet B lama tetap ada | Cavet baru dengan NIK Cavet B diterima, status DRAFT. Daftar dengan NIK itu: ['Cavet B Daftar Ulang 3273000000000002 TP-II Bandung (contoh) Draft Lihat Cavet B Daftar Ulang Ubah Cavet B Daftar Ulang', 'Cavet B Fiktif 3273000000000002 TP-II Bandung (contoh) Tidak memenuhi syarat Lihat Cavet B Fiktif']. | Berhasil |

## UC-09 Lihat Data Veteran (FR-015)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-61 | Cari dengan NPV | Data veteran, cari NPV dengan atau tanpa titik | Veteran yang sesuai tampil | Cari "09.000.015": 1 hasil, Cavet A tampil; cari "09000015": 1 hasil, Cavet A tampil. | Berhasil |
| BB-62 | Cari dengan NIK | Cari NIK 16 digit | Veteran yang sesuai tampil | Cari NIK 3273000000000001: 1 hasil, Cavet A Fiktif tampil. | Berhasil |
| BB-63 | Baca saja | Buka detail veteran | Tidak ada tombol ubah atau hapus data veteran | Detail veteran 42: tombol ubah atau hapus tidak ada, formulir ke /veteran tidak ada. PUT dan DELETE ke /veteran/42: 405 dan 405. | Berhasil |
| BB-116 | Status di rincian veteran | Buka detail satu veteran hidup dan satu veteran meninggal | Tidak ada lencana di samping nama. Baris Status di bawah NPV menulis Hidup atau Meninggal, dan Tanggal meninggal terisi untuk yang meninggal | Veteran hidup (Cavet A Fiktif, id 42): tidak ada lencana di samping nama, baris Status "Hidup". Veteran meninggal (Veteran Contoh 01, setelah BB-89): tidak ada lencana, baris Status "Meninggal", Tanggal meninggal "20 November 2026". Catatan: veteran meninggal bawaan seeder belum punya tanggal meninggal (menunggu D-5), jadi dipakai veteran yang meninggal lewat penetapan ahli waris. | Berhasil |
| BB-99 | Filter jenis veteran | Data veteran, pilih Jenis veteran Seroja, Terapkan | Hanya veteran Seroja yang tampil. Jumlah "N veteran sesuai filter" sama dengan isi daftar | Keterangan "5 veteran sesuai filter", baris di daftar 5, veteran Seroja di basis data 5. Jenis pada ekspor dengan filter yang sama: {'Seroja': 5}. | Berhasil |
| BB-100 | Filter provinsi dan status | Pilih Provinsi domisili dan Status Meninggal, Terapkan | Hanya veteran meninggal yang berdomisili di provinsi itu yang tampil | Provinsi JAWA BARAT, status Meninggal: 3 veteran sesuai filter; basis data 3 veteran meninggal berdomisili di JAWA BARAT; NIK pada ekspor sama dengan basis data: ya. | Berhasil |
| BB-101 | Pilihan provinsi sesuai cakupan | Sebagai `operator.tp2`, buka pilihan Provinsi domisili | Hanya provinsi domisili veteran dari TP-II Bandung yang tersedia | Pilihan provinsi operator.tp2: ['BANTEN', 'DKI JAKARTA', 'JAWA BARAT']. Provinsi domisili veteran TP-II Bandung di basis data: ['BANTEN', 'DKI JAKARTA', 'JAWA BARAT']. | Berhasil |
| BB-102 | Unduh CSV | Dengan filter aktif, pilih Unduh CSV, buka berkas di Excel | Isi sama dengan daftar pada filter itu. NIK 16 digit dan NPV tampil utuh | Bagian server: filter PKRI dan Hidup, 17 baris, sama dengan basis data (17): ya. Berkas diawali BOM UTF-8: ya, pemisah titik koma. NIK ditulis ="..." agar Excel tidak memotong: ya. Contoh baris: 1;Cavet A Fiktif;="09.000.015";="3273000000000001";PKRI;Golongan C;JAWA BARAT;TP-II Bandung (contoh);Hidup;. Kepala: attachment; filename=data-veteran-20261212-151033.csv. Membuka berkas di Excel: menunggu uji manual di browser. | |
| BB-103 | Unduh CSV di luar cakupan | Sebagai `operator.tp2`, Unduh CSV tanpa filter | Tidak ada veteran dari TP-II Surabaya atau Malang | Ekspor CSV operator.tp2 tanpa filter: 13 baris, satuan {'TP-II Bandung (contoh)': 13}. Tidak ada baris TP-II Surabaya atau Malang. | Berhasil |
| BB-107 | Unduh Excel | Dengan filter aktif, pilih Unduh Excel, buka berkas .xlsx | Isi sama dengan daftar pada filter itu, nomor urut 1, 2, 3, dan seterusnya. NIK 16 digit dan NPV utuh | Bagian server: berkas .xlsx berisi 17 baris (basis data 17), nomor urut ['1', '2', '3'] sampai 17, NIK disimpan sebagai teks 16 digit: ya. Kepala kolom: ['No', 'Nama', 'NPV', 'NIK', 'Jenis veteran', 'Golongan', 'Provinsi domisili', 'Satuan pendaftar', 'Status', 'Tanggal meninggal']. Membuka berkas di Excel: menunggu uji manual di browser. | |
| BB-108 | Cetak / PDF | Pilih Cetak / PDF, pada dialog cetak pilih Simpan sebagai PDF | Tab baru dengan kop, cakupan, filter, dan waktu cetak. Dialog cetak terbuka otomatis. PDF berisi seluruh baris sesuai filter | Bergantung JavaScript atau dialog cetak browser. Menunggu uji manual di browser. | |

## UC-10 Lihat Dashboard (FR-016, SC-05)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-64 | Dashboard Pusat | Sebagai `admin.pusat`, buka Dashboard | Ringkasan per jenis veteran, total, peta Indonesia berwarna, dan daftar cavet per status tampil | Ubin: {'Total': 42, 'PKRI': 17, 'Trikora': 10, 'Dwikora': 5, 'Seroja': 5, 'Perdamaian': 5} (basis data total 42, {'PKRI': 17, 'TRIKORA': 10, 'DWIKORA': 5, 'SEROJA': 5, 'PERDAMAIAN': 5}). Peta: 38 provinsi dapat diklik, jumlah per provinsi sama dengan basis data: ya, warna diatur per kelas jumlah. Bagian cavet per status tampil: ya. | Berhasil |
| BB-65 | Klik provinsi | Klik Jawa Barat di peta | Panel rincian menampilkan jumlah per jenis veteran untuk Jawa Barat | Rincian JAWA BARAT: {'PKRI': 8, 'Trikora': 4, 'Dwikora': 1, 'Seroja': 1, 'Perdamaian': 2, 'Jumlah': 16}. Basis data: 16, {'PKRI': 8, 'TRIKORA': 4, 'DWIKORA': 1, 'SEROJA': 1, 'PERDAMAIAN': 2}. | Berhasil |
| BB-66 | Filter hidup dan meninggal | Ganti filter Semua, Hidup, Meninggal | Angka ringkasan, warna peta, dan rincian ikut berubah | semua: total 42 (basis data 42), Jawa Barat di peta 16, rincian 16 (basis data 16); hidup: total 32 (basis data 32), Jawa Barat di peta 13, rincian 13 (basis data 13); meninggal: total 10 (basis data 10), Jawa Barat di peta 3, rincian 3 (basis data 3). Peta dan rincian ikut berubah sesuai filter. | Berhasil |
| BB-67 | Sebaran memakai domisili | Bandingkan jumlah DKI Jakarta dengan Data veteran (provinsi domisili) | Angka sama walau satuan pendaftarnya TP-II Bandung atau Bogor | DKI JAKARTA di dashboard: 5. Data veteran dengan filter provinsi DKI JAKARTA: 5. Satuan pendaftarnya: {'TP-II Bandung (contoh)': 2, 'TP-II Bogor (contoh)': 3}. | Berhasil |
| BB-68 | Cakupan TP-II | Sebagai `operator.tp2`, buka Dashboard | Provinsi di luar cakupan berwarna abu-abu tanpa angka | Provinsi dalam cakupan (dapat diklik, berangka): ['Banten', 'DKI Jakarta', 'Jawa Barat']; 35 provinsi lain abu-abu (warna di luar cakupan) tanpa angka. Total 13 = veteran TP-II Bandung di basis data (13). | Berhasil |
| BB-69 | Cakupan TP-I | Sebagai `operator.tp1`, buka Dashboard | Angka hanya dari veteran TP-II Bandung dan Bogor | Ubin TP-I: {'Total': 23, 'PKRI': 9, 'Trikora': 5, 'Dwikora': 3, 'Seroja': 3, 'Perdamaian': 3}. Basis data TP-II Bandung + Bogor: 23 ({'PKRI': 9, 'TRIKORA': 5, 'DWIKORA': 3, 'SEROJA': 3, 'PERDAMAIAN': 3}); Surabaya dan Malang tidak terhitung. | Berhasil |
| BB-105 | Filter tahun penetapan | Pilih Tahun penetapan 2025, Terapkan | Ubin, warna peta, tabel peringkat, dan rincian hanya menghitung veteran yang ditetapkan tahun 2025. Keterangan menyebut tahunnya | Tahun 2025: ubin {'Total': 14, 'PKRI': 6, 'Trikora': 4, 'Dwikora': 1, 'Seroja': 2, 'Perdamaian': 1} (basis data 14, {'PKRI': 6, 'SEROJA': 2, 'TRIKORA': 4, 'DWIKORA': 1, 'PERDAMAIAN': 1}). Peta dan tabel peringkat sama dengan basis data: ya ({12: 5, 16: 4, 11: 2, 17: 1, 15: 1, 14: 1}). Keterangan: "Veteran hidup dan meninggal yang ditetapkan tahun 2025 di seluruh Indonesia.". | Berhasil |
| BB-106 | Gabungan tahun dan status | Dengan tahun 2025 aktif, pilih Meninggal, lalu klik satu provinsi | Tahun tetap terpilih. Angka hanya veteran meninggal yang ditetapkan tahun 2025 | Klik Bali dengan tahun 2025 dan Meninggal: tahun tetap terpilih ya, alamat http://127.0.0.1:8123/dashboard?status=meninggal&tahun=2025&provinsi=17#rincian. Rincian {'PKRI': 0, 'Trikora': 1, 'Dwikora': 0, 'Seroja': 0, 'Perdamaian': 0, 'Jumlah': 1} (basis data 1). Total ubin 3 (basis data veteran meninggal tahun 2025: 3). | Berhasil |

## UC-13 Ajukan Pendaftaran Ahli Waris (FR-018)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-70 | Cari veteran | Sebagai `operator.tp2`, Ajukan ahli waris, cari NPV atau NIK veteran Bandung | Veteran tampil di hasil dengan tombol Pilih | Cari "09.000.001": Veteran Contoh 01 tampil dengan tombol "Pilih Veteran Contoh 01". | Berhasil |
| BB-71 | Cari veteran satuan lain | Cari NIK veteran TP-II Bogor | Pesan tidak ada veteran dengan NPV atau NIK itu di satuan Anda | Cari NIK veteran TP-II Bogor 9900000000000013: "Tidak ada veteran dengan NPV atau NIK "9900000000000013" di satuan Anda.". | Berhasil |
| BB-72 | Isian ahli waris kosong | Pilih veteran, Simpan sebagai draft tanpa isian | Pesan wajib diisi per kolom | Pesan per kolom: ['Nama ahli waris wajib diisi.', 'NIK wajib diisi.', 'Tanggal lahir wajib diisi.', 'Hubungan dengan veteran wajib diisi.', 'Alamat wajib diisi.']. | Berhasil |
| BB-73 | NIK ahli waris salah | Isi NIK ahli waris `12345` | Pesan NIK harus 16 digit | Pesan: "NIK harus 16 digit angka.". | Berhasil |
| BB-74 | Simpan draft | Isi ahli waris pertama, tanggal meninggal dikosongkan, Simpan | Pengajuan tersimpan sebagai Draft dengan satu baris riwayat | Dialihkan ke /ahli-waris/1. Pesan: "Pengajuan ahli waris untuk Veteran Contoh 01 tersimpan sebagai draft. Lengkapi dokumen lalu teruskan ke TP-I.". Status: DRAFT. Riwayat: "Riwayat status Urut dari yang terbaru. Riwayat tidak dapat diubah atau dihapus. Dibuat sebagai Draft Operator TP-II Demo, TP-II Bandung (contoh) 12 Desember 202". | Berhasil |
| BB-75 | Pengajuan aktif ganda | Ajukan lagi untuk veteran yang sama | Ditolak karena masih ada pengajuan aktif | Kirim langsung: "Pengajuan tidak dapat dibuat. Veteran ini sudah memiliki pengajuan ahli waris berstatus Draft. Pengajuan baru hanya bisa dibuat bila pengajuan sebelumnya ditolak. Lihat data veteran". Hasil cari veteran itu: "Veteran Contoh 01 09.000.001 9900000000000001 Pejuang Kemerdekaan RI Pilih Veteran Contoh 01". | Berhasil |
| BB-76 | Tambah dan lepas ahli waris | Di detail pengajuan, Tambah ahli waris kedua, lalu Lepas salah satu | Daftar ahli waris berubah sesuai aksi, dengan dialog konfirmasi saat melepas | Setelah tambah, tabel memuat Ahli Waris Satu Fiktif dan Ahli Waris Dua Fiktif (pesan "Ahli waris Ahli Waris Dua Fiktif ditambahkan."). Setiap baris punya tombol Lepas yang membuka dialog konfirmasi. Setelah Lepas, pesan "Ahli waris Ahli Waris Dua Fiktif dilepas dari pengajuan." dan Ahli Waris Dua Fiktif tidak ada lagi di tabel maupun basis data. Isi tabel sekarang: ['Ahli Waris Satu Fiktif', 'Sama Dengan Veteran'] (baris kedua dari BB-77 uji pertama). Munculnya dialog saat Lepas: menunggu uji manual di browser. | |
| BB-77 | NIK ahli waris sama dengan veteran | Tambah ahli waris dengan NIK veteran itu sendiri | Ditolak dengan pesan yang jelas | Uji pertama GAGAL: di pengajuan Veteran Contoh 01, ahli waris dengan NIK veteran (9900000000000001) diterima dengan pesan "Ahli waris Sama Dengan Veteran ditambahkan." (lihat temuan T-01). Setelah perbaikan, uji ulang di pengajuan Veteran Contoh 06: "NIK ahli waris tidak boleh sama dengan NIK veteran.", jumlah ahli waris tetap 1. Saat membuat pengajuan baru dengan NIK veteran: "NIK ahli waris tidak boleh sama dengan NIK veteran.". | Berhasil |
| BB-78 | Tanggal meninggal di masa depan | Isi tanggal meninggal besok | Ditolak | Ubah tanggal meninggal ke 2026-12-13: "Tanggal meninggal tidak boleh setelah hari ini.". | Berhasil |
| BB-79 | Unggah dokumen ahli waris | Unggah Surat kematian, KK, KEP veteran, Dokumen Tundayatu | Keempatnya tampil di tabel Dokumen | Jenis dokumen: ['Surat kematian (wajib)', 'KK (wajib)', 'KEP veteran (wajib)', 'Dokumen Tundayatu (wajib)']. Baris di tabel Dokumen (4): ['Surat kematian Wajib aw-15.pdf 39 KB Unduh Surat kematian', 'KK Wajib aw-16.pdf 39 KB Unduh KK', 'KEP veteran Wajib aw-17.pdf 39 KB Unduh KEP veteran', 'Dokumen Tundayatu Wajib aw-18.pdf 39 KB Unduh Dokumen Tundayatu']. | Berhasil |

## UC-14 Verifikasi Pengajuan Ahli Waris (FR-019, FR-022)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-80 | Teruskan saat belum lengkap | Pada pengajuan tanpa tanggal meninggal, centang, Teruskan ke TP-I | Ditolak dengan daftar kekurangan, termasuk tanggal meninggal | Pesan: "Keputusan belum tersimpan. Tanggal meninggal veteran belum diisi.". Status tetap DRAFT. | Berhasil |
| BB-81 | Teruskan ke TP-I | Lengkapi, centang, Teruskan ke TP-I, konfirmasi | Status Diajukan ke TP-I, pesan berhasil | Tanggal meninggal diisi 2026-11-20. Pesan: "Pengajuan ahli waris berhasil diteruskan ke TP-I.". Status: DIAJUKAN_KE_TP1. Dialog konfirmasi diperiksa manual. | Berhasil |
| BB-82 | Antrean TP-I | Sebagai `operator.tp1`, buka Verifikasi ahli waris | Pengajuan tampil di antrean | Antrean TP-I memuat pengajuan Veteran Contoh 01: ya. | Berhasil |
| BB-83 | Kembalikan tanpa catatan | Centang, Kembalikan dengan catatan kosong | Ditolak, catatan wajib diisi | Pesan: "Catatan wajib diisi.". Status tetap DIAJUKAN_KE_TP1. | Berhasil |
| BB-84 | Kembalikan dengan catatan | Isi catatan, Kembalikan | Status Dikembalikan. Catatan dan batas perbaikan tampil di sisi TP-II | Pesan TP-I: "Pengajuan ahli waris dikembalikan ke TP-II. Batas perbaikan 31 Desember 2026.". Status: DIKEMBALIKAN. Di sisi TP-II: " Pengajuan ahli waris, NPV 09.000.001, TP-II Bandung (contoh) Lihat data veteran Pengajuan dikembalikan untuk diperbaiki. Sisa 14 hari kerja Catatan: Surat kematian belum dilegalisasi. Batas perbaikan Kamis, 31 Desember 2026. Veteran NPV 09.000.001 NIK 9900000000000001 Jenis veteran Pejuang Kemerdekaan RI, Golongan B Provinsi do". | Berhasil |
| BB-85 | Ajukan ulang | Sebagai `operator.tp2`, Ajukan ulang | Status kembali Diajukan ke TP-I | Pesan: "Perbaikan pengajuan ahli waris berhasil diajukan ulang ke TP-I.". Status: DIAJUKAN_KE_TP1. | Berhasil |
| BB-86 | Teruskan ke Pusat | Sebagai `operator.tp1`, centang, Teruskan ke Pusat | Status Diteruskan ke Pusat | Pesan: "Pengajuan ahli waris berhasil diteruskan ke Pusat.". Status: DITERUSKAN_KE_PUSAT. | Berhasil |
| BB-87 | Tolak pengajuan | Pada pengajuan lain, Tolak dengan catatan | Status Ditolak, catatan tercatat. Veteran itu boleh diajukan lagi | Pesan: "Pengajuan ahli waris ditolak.". Status: DITOLAK. Catatan tercatat di riwayat: ya. Pencarian veteran itu lagi menampilkan tombol Pilih: ya. | Berhasil |
| BB-104 | Ringkasan pengajuan | Buka Verifikasi ahli waris sebagai `operator.tp2`, lalu Penetapan ahli waris sebagai `admin.pusat` | Ubin Total, Dalam proses, Disetujui, Ditolak tampil. Angka TP hanya dari satuan dalam cakupan, angka Pusat dari semua satuan | Basis data: {"DITOLAK":2,"DISETUJUI":1,"DRAFT":1} (keempatnya dari TP-II Bandung). operator.tp2: {'Total pengajuan': 4, 'Dalam proses': 1, 'Disetujui': 1, 'Ditolak': 2}; operator.tp1: {'Total pengajuan': 4, 'Dalam proses': 1, 'Disetujui': 1, 'Ditolak': 2}; admin.pusat: {'Total pengajuan': 4, 'Dalam proses': 1, 'Disetujui': 1, 'Ditolak': 2}. Angka sama karena belum ada pengajuan dari satuan lain di data uji; pemisahan cakupan antarsatuan diuji otomatis (test_ringkasan_pengajuan_mengikuti_cakupan). | Berhasil |

## UC-15 Tetapkan Pengajuan Ahli Waris (FR-020)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-88 | Antrean penetapan | Sebagai `admin.pusat`, buka Penetapan ahli waris | Pengajuan dari BB-86 tampil | Antrean penetapan memuat pengajuan Veteran Contoh 01: ya. | Berhasil |
| BB-89 | Setujui | Buka pengajuan, Setujui pengajuan, konfirmasi | Status Disetujui. Pesan "Status veteran tercatat meninggal." | Pesan: "Pengajuan ahli waris Veteran Contoh 01 disetujui. Status veteran tercatat meninggal.". Status: DISETUJUI. | Berhasil |
| BB-90 | Veteran tercatat meninggal | Buka data veteran itu | Status meninggal dengan tanggal dari pengajuan. Ahli waris yang disetujui tampil | Detail Veteran Contoh 01: Status "Meninggal", Tanggal meninggal "20 November 2026" (sama dengan tanggal di pengajuan 2026-11-20). Ahli waris yang disetujui tampil: Ahli Waris Satu Fiktif. Basis data: hidup = false, tanggal_meninggal 2026-11-20. | Berhasil |
| BB-91 | Dashboard ikut berubah | Dashboard, filter Meninggal | Jumlah meninggal bertambah satu | Total veteran meninggal di dashboard: 10 sebelum, 11 sesudah. | Berhasil |
| BB-92 | Pengajuan baru setelah disetujui | Sebagai `operator.tp2`, ajukan lagi untuk veteran itu | Ditolak (lihat Q-19) | Kirim langsung: "Pengajuan tidak dapat dibuat. Veteran ini sudah memiliki pengajuan ahli waris berstatus Disetujui. Pengajuan baru hanya bisa dibuat bila pengajuan sebelumnya ditolak. Lihat data veteran". Jumlah pengajuan veteran itu tetap 1. Hasil cari: "Veteran Contoh 01 09.000.001 9900000000000001 Pejuang Kemerdekaan RI Pilih Veteran Contoh 01". | Berhasil |
| BB-93 | Tolak tanpa alasan | Bawa pengajuan lain sampai Pusat, Tolak pengajuan dengan alasan kosong | Ditolak, alasan wajib diisi | Pesan: "Alasan penolakan wajib diisi.". Status tetap DITERUSKAN_KE_PUSAT. | Berhasil |
| BB-94 | Tolak dengan alasan | Isi alasan, konfirmasi | Status Ditolak. Data veteran tidak berubah (masih hidup) | Pesan: "Pengajuan ahli waris Veteran Contoh 04 ditolak." Status: DITOLAK. Veteran Contoh 04 di basis data tetap hidup, tanggal meninggal kosong. | Berhasil |
| BB-95 | Alasan penolakan Pusat tersembunyi | Buka pengajuan BB-94 sebagai `operator.tp2` dan `operator.tp1` | Status Ditolak tampil, alasan Pusat tidak tampil. Sebagai `admin.pusat`, alasan tampil | operator.tp2: status Ditolak tampil, alasan Pusat tidak tampil; operator.tp1: status Ditolak tampil, alasan Pusat tidak tampil; admin.pusat: status Ditolak tampil, alasan Pusat tampil. | Berhasil |

## Riwayat status (FR-021, SC-06)

| No | Skenario | Langkah | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| BB-96 | Riwayat cavet lengkap | Buka tab Riwayat Cavet A setelah BB-56 | Satu baris per perpindahan: Draft, Diajukan ke TP-I, Dikembalikan, Diajukan ke TP-I, Diteruskan ke Pusat, Menunggu penetapan, Memenuhi syarat. Setiap baris memuat pelaku dan waktu | 7 baris, urut dari yang lama: ['Didaftarkan sebagai Draft', 'Draft menjadi Diajukan ke TP-I', 'Diajukan ke TP-I menjadi Dikembalikan', 'Dikembalikan menjadi Diajukan ke TP-I', 'Diajukan ke TP-I menjadi Diteruskan ke Pusat', 'Diteruskan ke Pusat menjadi Menunggu penetapan', 'Menunggu penetapan menjadi Memenuhi syarat']. Setiap baris memuat pelaku dan waktu: ya. | Berhasil |
| BB-97 | Riwayat ahli waris lengkap | Buka Riwayat status pengajuan BB-89 | Satu baris per perpindahan dengan pelaku, waktu, dan catatan bila ada | 6 baris, urut dari yang lama: ['Dibuat sebagai Draft', 'Draft menjadi Diajukan ke TP-I', 'Diajukan ke TP-I menjadi Dikembalikan', 'Dikembalikan menjadi Diajukan ke TP-I', 'Diajukan ke TP-I menjadi Diteruskan ke Pusat', 'Diteruskan ke Pusat menjadi Disetujui']. Pelaku dan waktu di setiap baris: ya. Baris dengan catatan: ['Diajukan ke TP-I menjadi Dikembalikan Operator TP-I Demo, TP-I Jawa Barat (contoh) 12 Desember 2026, 15.16 Catatan: Surat kematian belum dilegalisasi. Batas perbaikan: 31 Desember 2026']. | Berhasil |
| BB-98 | Riwayat tidak dapat diubah | Periksa layar riwayat | Tidak ada tombol ubah atau hapus riwayat | Elemen aksi (tombol, formulir, tautan) di bagian riwayat cavet dan pengajuan: [[], []]. route:list --path=riwayat: "ERROR Your application doesn't have any routes matching the given criteria.". | Berhasil |

## Di luar cakupan pengujian ini

- **UC-11 Kelola Akun Operator (FR-017)** belum dibangun. Akun dibuat lewat seeder sesuai PRD.
- **Dua penetapan bersamaan tanpa NPV ganda (FR-014)** sulit diuji manual. Sudah diuji otomatis (`test_nomor_urut_npv_berjalan_per_awalan` dan indeks unik NPV di basis data).

## Rekap

| Use case | Jumlah kasus | Berhasil | Gagal | Menunggu uji manual |
|---|---|---|---|---|
| UC-01 Login | 12 | 10 | 0 | 2 |
| Pembatasan akses | 7 | 7 | 0 | 0 |
| UC-02 Kelola Data Cavet | 16 | 9 | 0 | 7 |
| UC-03 Upload Dokumen Cavet | 9 | 9 | 0 | 0 |
| UC-04 Lihat Data Cavet | 4 | 4 | 0 | 0 |
| UC-05, UC-06, UC-12 Verifikasi Berkas Cavet | 12 | 10 | 0 | 2 |
| UC-07 Verifikasi Akhir | 2 | 2 | 0 | 0 |
| UC-08 Kelola Hasil Penetapan | 7 | 7 | 0 | 0 |
| UC-09 Lihat Data Veteran | 11 | 8 | 0 | 3 |
| UC-10 Lihat Dashboard | 8 | 8 | 0 | 0 |
| UC-13 Ajukan Ahli Waris | 10 | 9 | 0 | 1 |
| UC-14 Verifikasi Ahli Waris | 9 | 9 | 0 | 0 |
| UC-15 Tetapkan Ahli Waris | 8 | 8 | 0 | 0 |
| Riwayat status | 3 | 3 | 0 | 0 |
| **Total** | **118** | **103** | **0** | **15** |

Kasus yang menunggu uji manual di browser: BB-25, BB-26, BB-40, BB-42, BB-76, BB-102, BB-107, BB-108, BB-109, BB-110, BB-111, BB-112, BB-113, BB-114, BB-115. Bagian server kasus-kasus itu sudah diperiksa (lihat kolom Hasil sebenarnya). BB-77 gagal pada uji pertama dan berhasil setelah perbaikan (T-01).

## Temuan

| No | No kasus | Uraian masalah | Bukti | Tindak lanjut |
|---|---|---|---|---|
| T-01 | BB-77 | Galat. Lewat Tambah ahli waris di detail pengajuan, ahli waris dengan NIK yang sama dengan NIK veteran diterima. Aturannya sudah ada di `PengajuanAhliWarisService::tambahAhliWaris`, tetapi Policy lebih dulu memuat relasi `veteran.cavet` hanya dengan kolom `id` dan `satuan_id`, sehingga NIK veteran terbaca kosong dan pemeriksaan terlewati. Saat membuat pengajuan baru, aturan ini sudah berjalan | `BB-77-nik-veteran.html` | Diperbaiki: NIK veteran dibaca langsung dari tabel `cavet`. Ditambah feature test `test_nik_ahli_waris_tidak_boleh_sama_dengan_nik_veteran` (gagal pada kode lama, lulus setelah perbaikan). Uji ulang berhasil. Ahli waris uji yang sempat tersimpan di pengajuan Veteran Contoh 01 tetap ada di basis data pengembangan sampai `migrate:fresh` berikutnya |
| T-02 | BB-51 | Catatan, bukan galat (kemudian diperbaiki). Setelah batas perbaikan terlampaui, tombol Ubah data dan unggah dokumen masih tersedia bagi TP-II walaupun Ajukan ulang sudah ditutup. PRD tidak melarangnya dan status tidak berubah | `BB-51-detail.html` | Diperbaiki setelah pembekuan kode diundur, mengikuti PRD (perbaikan hanya dalam batas 14 hari kerja, FR-019, FR-022). Setelah lewat batas, Ubah data, unggah dokumen, dan ubah pengajuan ahli waris ditolak (403) dan tombolnya tidak tampil. Pada hari batas masih boleh. Ditambah feature test `test_ubah_dan_unggah_tertutup_setelah_lewat_batas` dan `test_ubah_pengajuan_tertutup_setelah_lewat_batas`. Dicek ulang pada Cavet E: tombol Ubah data dan formulir unggah tidak tampil, alamat ubah menjawab 403 |
| T-03 | BB-75, BB-92 | Catatan, bukan galat (kemudian diperbaiki). Hasil pencarian veteran tetap menampilkan tombol Pilih untuk veteran yang sudah punya pengajuan aktif atau disetujui. Penolakannya baru tampil setelah Pilih, dengan pesan yang jelas | `BB-75-cari.html`, `BB-92-cari.html` | Diperbaiki. Hasil pencarian menampilkan "Sudah diajukan", lencana status, dan tautan Lihat pengajuan sebagai pengganti tombol Pilih. Veteran yang pengajuannya ditolak tetap mendapat tombol Pilih. Aturan BR-21 tetap diperiksa di server. Feature test `test_pengajuan_aktif_ganda_ditolak_dan_boleh_lagi_setelah_ditolak` diperluas |
| T-04 | BB-21 | Catatan teks. Riwayat cavet menulis "Didaftarkan sebagai Draft", sedangkan riwayat pengajuan ahli waris menulis "Dibuat sebagai Draft". Maknanya sama | `BB-21-riwayat.html` | Diperbaiki. Riwayat cavet kini juga menulis "Dibuat sebagai Draft" |
