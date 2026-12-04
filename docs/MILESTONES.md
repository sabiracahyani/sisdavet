# Milestone pengerjaan

Diperbarui: Kamis 3 Desember 2026, 21.00. Acuan: `CLAUDE.md`, `docs/PRD.md`, `docs/erd32.puml`, `docs/DESIGN.md`.

Dokumen ini hanya mengatur urutan dan batas pengerjaan. Isi fitur tetap mengikuti PRD. Tidak ada fitur, tabel, kolom, peran, atau status baru di sini.

## 1. Keadaan repo saat ini

Diperiksa 3 Desember 2026 malam.

| Yang diperiksa | Temuan |
|---|---|
| `git log` | Satu commit, `27c4349 first commit` (1 Des). Isinya dokumen (`CLAUDE.md`, `docs/`), `data/npv_wilayah.csv`, dan skill anti-slop. Tidak ada kode aplikasi |
| Perubahan belum di-commit | `CLAUDE.md`, `docs/PRD.md`, `docs/erd32.png`, `docs/erd32.puml` berubah. `.env.example` (kosong) dan `.gitignore` (hanya `.env`) belum dilacak |
| `app/`, `app/Models`, `routes/`, `database/migrations`, `database/seeders`, `tests/` | Tidak ada. Laravel belum dipasang |
| Lingkungan | PHP 8.2.12 (XAMPP) dengan `pdo_pgsql`, Composer 2.11.3, Node 22.11.0. `gh` belum terpasang. Remote: `github.com/sabiracahyani/sisdavet` |

Status sprint:

| Sprint | Status | Bukti |
|---|---|---|
| 0 sampai 7 | Belum dimulai | Tidak ada migration, model, rute, atau pengujian |

## 2. Keputusan yang harus diambil sebelum atau saat mengerjakan

Butir ini menghambat sprint tertentu. Nilai bawaan dipakai hanya bila Sabira menyetujuinya.

| No | Hal | Menghambat | Usulan bawaan |
|---|---|---|---|
| D-1 | Laravel 13.45 (rilis stabil terbaru) butuh PHP 8.3. PHP di mesin ini 8.2.12. Laravel 12.75 masih jalan di PHP 8.2. `CLAUDE.md` meminta "versi stabil terbaru" dan "PHP 8.2 atau lebih baru" | Sprint 0, malam ini | Pilih salah satu: (a) naikkan PHP ke 8.3 lalu pakai Laravel 13, atau (b) pakai Laravel 12 dan catat alasannya di README. (b) lebih cepat |
| D-2 | Kredensial Neon (connection string langsung, non-pooled) | Sprint 0 | Sabira mengisi `.env` sendiri. Kredensial tidak ditempel ke percakapan |
| D-3 | Nama dokumen wajib cavet tidak tercantum di PRD (Appendix D hanya menyebut "daftar dokumen wajib cavet", Q-13) | Seeder `jenis_dokumen`, Sprint 2 | Sabira memberi daftar nama dari FV-1 dan FV-2. Tanpa daftar itu, seeder hanya memuat FV-7 dan dokumen ahli waris, dan pemeriksaan "dokumen wajib lengkap" tidak bisa diuji |
| D-4 | Format NPV: PRD menyebut "awalan dua digit lalu nomor urut", tanpa panjang nomor urut (Q-17, A-04) | Sprint 4 | Nomor urut per awalan (A-04), diberi nol di depan sampai panjang tetap. Panjangnya perlu dipilih Sabira. Diberi `// TODO validasi: Q-17` |
| D-5 | Tanggal meninggal veteran: FR-018 memasukkannya ke form ahli waris, tetapi `pengajuan_ahli_waris` tidak punya kolom itu. Satu-satunya kolom adalah `veteran.tanggal_meninggal`, sedangkan BR-20 menyatakan data veteran baca saja. Kapan `veteran.hidup` berubah juga belum diputuskan (Q-19) | Sprint 6 | **Diputuskan 4 Des 2026 (Opsi 2).** Kolom baru `pengajuan_ahli_waris.tanggal_meninggal` diisi TP-II dan ikut diverifikasi. Saat Pusat mencatat DISETUJUI, sistem menyalin tanggal ke `veteran.tanggal_meninggal` dan mengubah `veteran.hidup` menjadi meninggal dalam satu transaksi. DITOLAK tidak mengubah data veteran. PRD (FR-018, FR-020, BR-20, W-06, Appendix B) dan ERD sudah diperbarui. Q-19 tetap menunggu Pusvet |
| D-6 | Cakupan dashboard untuk TP: FR-016 menyebut "TP hanya wilayahnya", sedangkan BR-08 membatasi menurut hierarki satuan. Keduanya bisa berbeda bila veteran pindah provinsi dari satuan pendaftarnya | Sprint 5 | Ikuti BR-08 (cakupan satuan), lalu kelompokkan per provinsi domisili. Perlu persetujuan |

Catatan teknis untuk Sprint 0: status cavet disimpan sebagai FK ke `status_cavet`, bukan string. Indeks unik parsial pada `cavet.nik` harus menyebut id status di klausa `WHERE`, jadi baris `status_cavet` perlu id tetap (diisi di migration atau seeder dengan id eksplisit). Kode status (`kode`) dipetakan ke backed enum PHP.

## 3. Jadwal per hari

| Hari | Tanggal | Pekerjaan | Pemilik |
|---|---|---|---|
| Kamis malam | 3 Des | Putuskan D-1 dan D-2. Sprint 0. Mulai Sprint 1 bila Sprint 0 selesai | Claude dan Sabira |
| Jumat | 4 Des | Sprint 1 (login, peran, hierarki satuan, kerangka tampilan). Sprint 2 (data cavet dan dokumen). Titik periksa 1 di akhir hari | Claude |
| Sabtu | 5 Des | Sprint 3 (verifikasi TP-II dan TP-I, kembalikan, tolak, 14 hari kerja, riwayat). Sprint 4 (verifikasi akhir Pusat, penetapan MS atau TMS, NPV, data veteran). Titik periksa 2 di akhir hari | Claude |
| Minggu | 6 Des | Sprint 5 (dashboard sederhana). Sprint 6 (ahli waris minimal). Perbaikan bug. Pembekuan kode malam hari | Claude |
| Senin | 7 Des | Pengujian black box per use case. Hasil disimpan apa adanya. Deploy ke Vercel (session `cookie`, berkas di penyimpanan objek, koneksi Neon pooled). Bila sampai sore deploy belum berjalan, UAT memakai aplikasi lokal dan deploy dilanjutkan 12 sampai 13 Des | Sabira, Claude membantu perbaikan bug dan deploy |
| Selasa sampai Kamis | 8 sampai 10 Des | UAT terbatas. Catat temuan. Perbaiki bug saja | Sabira, Claude untuk bug |
| Jumat | 11 Des | Perbaikan terakhir. Kumpulkan bukti Bab 4 | Sabira dan Claude |
| Sabtu dan Minggu | 12 dan 13 Des | Cadangan | |
| Senin | 14 Des | Pendaftaran | Sabira |

Setelah pembekuan kode (Minggu 6 malam) tidak ada fitur baru. Perubahan kode hanya untuk bug yang ditemukan saat black box atau UAT.

## 4. Rincian sprint

Setiap butir checklist dirancang muat dalam satu sesi kerja (sekitar 1 sampai 2 jam).

### Sprint 0. Fondasi (Kamis 3 malam)

**Checklist**
- [ ] Putuskan D-1 (versi Laravel). Pasang Laravel. Folder repo tidak kosong, jadi buat proyek di folder sementara lalu pindahkan, tanpa menimpa `docs/`, `data/`, `CLAUDE.md`, `.claude/`
- [ ] Hubungkan Neon lewat `.env` (D-2), `sslmode=require`. Isi `.env.example` tanpa rahasia. Catat versi Laravel di README
- [ ] Migration 10 tabel master: `peran`, `provinsi`, `satuan`, `kategori`, `jenis_veteran`, `golongan`, `jenis_dokumen`, `hubungan_keluarga`, `status_cavet`, `status_pengajuan`
- [ ] Migration 14 tabel transaksi sesuai urutan CLAUDE.md: `pengguna`, `cavet`, `dokumen_cavet`, `riwayat_status_cavet`, `verifikasi_cavet`, `penetapan_cavet`, `veteran`, `urutan_npv`, `pengajuan_ahli_waris`, `ahli_waris`, `detail_pengajuan_ahli_waris`, `dokumen_pengajuan`, `riwayat_status_pengajuan`, `verifikasi_pengajuan`. Indeks FK sesuai Appendix B. Indeks unik parsial `cavet.nik`
- [ ] Model 24 tabel dengan `protected $table` dan relasi. Backed enum PHP untuk status, tingkat satuan, jenis kelamin, hasil penetapan, peruntukan dokumen, tingkat verifikasi
- [ ] Seeder master sesuai Appendix D: peran, kategori (nilai PRD), 38 provinsi dari CSV (buang BOM, kode sebagai teks, lewati tiga baris "SEMUA PROVINSI"), 5 jenis veteran, 21 golongan, jenis dokumen (menunggu D-3), hubungan keluarga, status cavet, status pengajuan
- [ ] Seeder demo fiktif: 1 Pusat, beberapa TP-I, TP-II di bawahnya, 3 akun demo
- [ ] `php artisan migrate:fresh --seed` berhasil di Neon

**FR dan BR:** belum ada FR yang selesai. Menyiapkan BR-14, BR-15, BR-19, BR-24, BR-27, NFR-M1, NFR-M2, NFR-P2, NFR-S7.

**Kriteria selesai**
- `migrate:fresh --seed` berjalan tanpa galat di Neon.
- 24 tabel ada dengan nama sama persis dengan ERD.
- Jumlah baris: provinsi 38, jenis veteran 5, golongan 21, status cavet 8, status pengajuan 6, peran 3.
- Satu pengujian memastikan indeks unik parsial menolak NIK ganda yang masih aktif.

**Pertanyaan terbuka**
- Q-01: kunci `cavet` memakai `id` (A-01).
- Q-02: indeks parsial mengecualikan status TMS dan DITOLAK, serta baris yang dihapus. MS tetap terkunci. `// TODO validasi: Q-02`.
- Q-17: kategori AD 21, AL 22, AU 23, Polri 24 (nilai PRD). Kode provinsi dari CSV tanpa koreksi. `// TODO validasi: Q-17`.
- Q-18: Pembela lainnya dan Anumerta tidak di-seed.
- Q-20, A-12: satu TP-II berinduk ke satu TP-I.

**Bukti Bab 4:** keluaran `migrate:fresh --seed`, daftar tabel di Neon, hasil `php artisan test`.

### Sprint 1. Login, peran, hierarki satuan, kerangka tampilan (Jumat 4 pagi)

**Checklist**
- [ ] Login dengan `username` dan kata sandi. Tolak akun nonaktif. Tanpa registrasi dan tanpa lupa kata sandi lewat email. Model autentikasi memakai tabel `pengguna`
- [ ] Middleware peran dan query scope satuan (TP-II unitnya, TP-I TP-II di bawahnya, Pusat semua). Scope dipakai ulang di semua sprint berikutnya
- [ ] Tailwind dengan token DESIGN.md bagian 9, font Public Sans lokal
- [ ] Komponen Blade: `x-status-badge`, `x-button`, `x-field`, `x-table`, `x-dialog`, `x-flash`, `x-page-header`
- [ ] Kerangka: header, sidebar per peran sesuai Appendix C (hanya menu untuk fitur yang sudah ada), laci di bawah 1024 px. Halaman dashboard kosong per peran
- [ ] Feature test login dan pembatasan akses

**FR dan BR:** FR-001, FR-002 (fondasi), BR-08, BR-24, NFR-S1, NFR-S2, NFR-S6.

**Kriteria selesai**
- Tiga akun demo masuk dan diarahkan ke dashboard perannya.
- Kredensial salah dan akun nonaktif ditolak dengan pesan jelas.
- Halaman selain login mengalihkan ke login bila belum masuk.
- Rute milik peran lain mengembalikan 403.
- Laporan anti-slop PASS atau FAIL untuk kerangka tampilan.

**Pertanyaan terbuka**
- Q-08, A-13: UC-11 tidak dikerjakan di sprint ini. Akun dibuat lewat seeder.

**Bukti Bab 4:** tangkapan layar login, pesan gagal login, dashboard tiap peran, menu tiap peran, hasil test.

### Sprint 2. Data cavet dan dokumen (Jumat 4 siang sampai malam)

**Checklist**
- [ ] Daftar cavet dengan pagination 15, pencarian, eager loading, scope satuan. Keadaan kosong sesuai DESIGN.md
- [ ] Form tambah cavet dengan Form Request: NIK 16 digit, isian wajib, kategori, provinsi domisili, usul golongan dalam `optgroup` per jenis veteran
- [ ] Pemeriksaan NIK sesuai BR-09: NIK yang masih diproses atau sudah MS ditolak sambil menampilkan status yang ada. Simpan sebagai DRAFT bersama satu baris riwayat dalam satu transaksi (`CavetService`)
- [ ] Ubah cavet DRAFT. Cavet DITOLAK tampil baca saja
- [ ] Unggah dokumen ke storage privat, validasi tipe dan ukuran, unduh lewat rute berotorisasi (Policy)
- [ ] Detail cavet: tab Data, Dokumen, Riwayat
- [ ] Feature test: simpan, NIK ganda, akses lintas satuan ke detail dan unduhan
- [ ] (Dipotong pertama bila mepet) FR-005 hapus DRAFT dengan konfirmasi, soft delete

**FR dan BR:** FR-003, FR-004 (bagian DRAFT), FR-005 (opsional), FR-007, FR-008 (tanpa alasan TMS, menyusul di Sprint 4), BR-09, BR-10, BR-11, BR-12, BR-14, BR-16, NFR-S3, NFR-S5, NFR-AU2.

**Kriteria selesai**
- Isian kosong atau NIK salah ditolak dengan pesan yang menyebut isiannya.
- NIK aktif ganda ditolak. NIK yang pernah TMS diterima sebagai cavet baru.
- Cavet baru berstatus DRAFT dengan tepat satu baris riwayat.
- TP-II satuan lain mendapat 403 pada detail dan unduhan dokumen.
- Berkas tidak dapat dibuka lewat URL publik.

**Pertanyaan terbuka**
- Q-13, D-3: daftar dokumen wajib dan isian FV-1/FV-2. Isian memakai A-02 (data diri dasar).
- Q-02: NIK yang pernah DITOLAK diizinkan. `// TODO validasi: Q-02`.
- Q-03: soft delete (ERD punya `deleted_at`).
- A-14: tipe PDF, JPG, PNG dan ukuran maksimal ditetapkan pengembang, bisa diubah.

**Bukti Bab 4:** layar daftar, form, galat validasi, pesan NIK ganda, detail tiga tab, unduh dokumen, 403 lintas satuan. Data uji: cavet fiktif dua satuan.

### Sprint 3. Verifikasi TP-II dan TP-I (Sabtu 5 pagi)

**Checklist**
- [ ] Mesin transisi status di `CavetService`: hanya transisi pada matriks PRD. Status dan riwayat dalam satu `DB::transaction`
- [ ] Layar verifikasi: ringkasan, dokumen, panel keputusan dengan centang tanda tangan atasan. Tombol nonaktif sebelum dicentang. Catat `verifikasi_cavet`
- [ ] Teruskan TP-II (DRAFT ke DIAJUKAN_KE_TP1) dengan pemeriksaan isian, usul golongan, dan dokumen wajib. Galat menyebut dokumen yang kurang
- [ ] Teruskan TP-I (DIAJUKAN_KE_TP1 ke DITERUSKAN_KE_PUSAT) dengan unggah FV-7
- [ ] Kembalikan dan Tolak: dialog dengan catatan wajib. Batas 14 hari kerja tersimpan di `batas_perbaikan`
- [ ] Perbaikan cavet DIKEMBALIKAN oleh TP-II, lalu ajukan ulang ke DIAJUKAN_KE_TP1. Tampilkan catatan dan "Sisa N hari kerja" atau "Lewat batas"
- [ ] Feature test: tiap transisi sah, transisi di luar matriks ditolak, catatan kosong ditolak, hitung hari kerja

**FR dan BR:** FR-004 (bagian DIKEMBALIKAN), FR-006, FR-009, FR-010, FR-011, FR-021, FR-022, BR-02, BR-03, BR-04, BR-11, BR-13, BR-26.

**Kriteria selesai**
- Setiap transisi dari matriks untuk TP-II dan TP-I berjalan dan menghasilkan tepat satu baris riwayat.
- Transisi yang tidak ada di matriks ditolak oleh service, bukan hanya disembunyikan tombolnya.
- Kembalikan dan tolak tanpa catatan ditolak.
- Batas perbaikan 14 hari kerja tersimpan dan sisa hari tampil. Penanda lewat batas muncul setelah tanggal terlampaui.
- Laporan anti-slop untuk layar verifikasi.

**Pertanyaan terbuka**
- Q-04: penolakan setelah lewat batas dilakukan manual oleh TP-II atau TP-I. Tanpa penjadwal. `// TODO validasi: Q-04`.
- Q-14, A-09: FV-7 diunggah saat Teruskan TP-I.
- Q-15, A-10: checklist berupa centang.
- Q-16, A-11: TP-II boleh mengembalikan (DRAFT ke DIKEMBALIKAN).
- Hari kerja dihitung Senin sampai Jumat. Hari libur nasional tidak dihitung karena PRD tidak menyediakan data libur. `// TODO validasi`.
- Temuan: perbaikan DIKEMBALIKAN langsung menuju DIAJUKAN_KE_TP1 tanpa melewati centang TP-II lagi. Ini sesuai matriks, tetapi perlu dicek ke Pusvet.

**Bukti Bab 4:** layar verifikasi sebelum dan sesudah dicentang, dialog kembalikan dengan tanggal batas, cavet DIKEMBALIKAN dengan sisa hari, cavet DITOLAK baca saja, tab riwayat berisi rangkaian lengkap.

### Sprint 4. Pusat, penetapan, NPV, data veteran (Sabtu 5 siang sampai malam)

**Checklist**
- [ ] Verifikasi akhir Pusat: daftar DITERUSKAN_KE_PUSAT, ubah ke MENUNGGU_PENETAPAN. Tanpa tombol kembalikan
- [ ] Layar penetapan: MS dengan golongan (terisi usulan TP-II) atau TMS dengan alasan. Isi tanggal sidang dan nomor berita acara. Dialog konfirmasi
- [ ] `PenetapanService`: MS membuat `veteran` dan NPV dalam satu transaksi dengan `lockForUpdate` pada `urutan_npv`. Awalan dari kategori, atau dari `provinsi.kode_npv` untuk Umum
- [ ] Alasan TMS hanya dikirim ke Admin Pusat (Policy di server, bukan hanya di Blade)
- [ ] Daftar dan detail veteran baca saja, pencarian NPV atau NIK, scope satuan
- [ ] Feature test: MS menghasilkan satu veteran dan NPV unik, TMS menyimpan alasan, TP-II dan TP-I tidak menerima alasan TMS, awalan NPV per kategori, akses lintas satuan

**FR dan BR:** FR-008 (alasan TMS), FR-012, FR-013, FR-014, FR-015, BR-05, BR-06, BR-07, BR-15, BR-16, BR-17, BR-20, BR-25, NFR-S4.

**Kriteria selesai**
- Skenario SC-02 berjalan dari input sampai NPV terbit.
- Dua penetapan MS berurutan dengan awalan sama menghasilkan nomor urut berbeda. Kolom `npv` unik di database.
- Respons halaman cavet TMS untuk TP-II dan TP-I tidak memuat teks alasan.
- Tidak ada rute ubah atau hapus veteran.

**Pertanyaan terbuka**
- Q-05, A-05: tanggal sidang dan nomor berita acara disimpan di `penetapan_cavet`. Tanpa input batch dan tanpa koreksi hasil.
- Q-17, A-04, D-4: nomor urut per awalan, format panjang menunggu D-4.
- Q-18: golongan Admin Pusat boleh berbeda dari usulan.

**Bukti Bab 4:** layar verifikasi akhir, form penetapan MS dan TMS, pesan berhasil dengan NPV, daftar veteran, pencarian NPV, detail cavet TMS dilihat Admin Pusat dan dilihat TP-II (tanpa alasan).

### Sprint 5. Dashboard sederhana (Minggu 6 pagi)

**Checklist**
- [ ] Seeder data uji fiktif lintas provinsi: veteran hidup dan meninggal pada beberapa jenis veteran
- [ ] Ubin ringkasan: total veteran dan lima jenis veteran (join golongan ke jenis_veteran)
- [ ] Tabel sebaran provinsi menurut domisili, filter hidup atau meninggal, scope sesuai peran (D-6)
- [ ] Feature test: angka dashboard sama dengan hitungan langsung dari database untuk tiap peran
- [ ] Peta Indonesia per provinsi, berwarna bertingkat menurut jumlah veteran, dengan legenda. Wajib (permintaan dosen pembimbing), tidak masuk daftar potong. Pakai data batas wilayah berlisensi terbuka (cek lisensi dulu), 38 provinsi, tanpa bergantung CDN luar. Pencocokan provinsi dengan tabel provinsi memakai nama, bukan kode_npv
- [ ] Klik provinsi pada peta menampilkan rincian: jumlah per jenis veteran dan filter hidup atau meninggal
- [ ] Peta Pusat menampilkan seluruh Indonesia. Peta TP-I dan TP-II hanya menampilkan angka dalam cakupan satuannya (D-6). Tetap per provinsi, tidak per kabupaten

**FR dan BR:** FR-016, BR-18, BR-19, BR-27.

**Kriteria selesai**
- Angka ubin, tabel, peta, dan rincian provinsi sama dengan hasil query pada data uji.
- Provinsi di luar cakupan TP tidak menampilkan angka.
- Veteran meninggal tetap terhitung dan bisa difilter.
- TP-II dan TP-I hanya melihat angka dalam cakupannya.

**Pertanyaan terbuka**
- D-6: cakupan TP.
- Q-18: hanya lima jenis veteran.

**Bukti Bab 4:** dashboard tiap peran, dashboard dengan filter meninggal, tabel provinsi, hasil query pembanding.

### Sprint 6. Ahli waris versi minimal (Minggu 6 siang)

Definisi versi minimal: alur TP-II, TP-I, lalu Pusat dengan status yang sama seperti matriks pengajuan di PRD (DRAFT, DIAJUKAN_KE_TP1, DIKEMBALIKAN, DITERUSKAN_KE_PUSAT, DISETUJUI, DITOLAK), unggah dokumen, riwayat, dan pembatasan akses. Layar memakai ulang kerangka daftar, detail, dan verifikasi yang sama dari DESIGN.md. Tidak ada tampilan tambahan.

**Checklist**
- [ ] Cari veteran (NPV atau NIK) dalam scope, buat pengajuan DRAFT dengan data ahli waris dan hubungan keluarga. Tolak bila veteran masih punya pengajuan aktif
- [ ] Unggah dan unduh dokumen pengajuan (pola Sprint 2)
- [ ] `PengajuanAhliWarisService` memakai pola transisi Sprint 3: teruskan, kembalikan, tolak di TP-II dan TP-I, perbaikan dalam 14 hari kerja
- [ ] Penetapan Pusat: DISETUJUI atau DITOLAK, tanpa kembalikan
- [ ] Feature test: skenario SC-03, pengajuan aktif ganda, akses lintas satuan, transisi di luar matriks

**FR dan BR:** FR-018, FR-019, FR-020, FR-021, FR-022, BR-21, BR-22, BR-23.

**Kriteria selesai**
- Skenario SC-03 berjalan dan riwayatnya lengkap.
- Pengajuan kedua untuk veteran yang sama ditolak selama pengajuan pertama masih aktif.
- Operator di luar cakupan mendapat 403.

**Pertanyaan terbuka**
- Q-06: verifikasi dan penetapan Pusat digabung, tanpa MENUNGGU_PENETAPAN.
- Q-19, D-5: tanggal meninggal dan perubahan `veteran.hidup`.
- A-06: satu pengajuan bisa memuat beberapa ahli waris.

**Bukti Bab 4:** layar cari veteran, form pengajuan, verifikasi TP-II dan TP-I, penetapan Pusat, riwayat pengajuan.

### Penutup Minggu 6 dan pembekuan kode

- [ ] Jalankan `php artisan test` dan `migrate:fresh --seed`. Catat hasilnya apa adanya
- [ ] Periksa `route:list` untuk middleware tiap rute
- [ ] Laporan anti-slop untuk semua layar
- [ ] (Hanya bila semua di atas selesai) UC-11 Kelola Akun Operator (FR-017)
- [ ] Commit dan tandai sebagai versi pembekuan

### Sprint 7. Pengujian dan perbaikan bug (7 sampai 11 Des)

- [ ] Black box per use case, hasil nyata termasuk yang gagal
- [ ] Perbaiki bug yang ditemukan. Setiap perbaikan disertai pengujian ulang kasusnya
- [ ] Rekap bukti Bab 4

## 5. Titik periksa dan pemotongan

Urutan pemotongan berlaku tetap. Setiap titik periksa yang tidak lolos memicu langkah potong berikutnya.

1. UC-11 (FR-017) dan FR-005 dihapus dari rencana. Akun tetap dari seeder.
2. Ahli waris dikurangi menjadi alur TP-II, TP-I, Pusat tanpa fitur pendukung: pencarian hanya dengan NPV, satu ahli waris per pengajuan. Kriteria FR yang tidak terpenuhi dicatat jujur di Bab 4.
3. Peta dashboard TIDAK dipotong. Bila waktu Minggu tidak cukup, laporkan ke Sabira. Tampilan peta boleh disederhanakan (tanpa zoom atau animasi) tetapi peta berwarna dan rincian per provinsi tetap ada.
4. Bila Sprint 4 terlambat, laporkan ke Sabira. Riwayat status, pembatasan akses, dan penomoran NPV tidak dipotong.

| Titik periksa | Waktu | Syarat lolos | Bila tidak lolos |
|---|---|---|---|
| 1 | Akhir Jumat 4 Des | Sprint 2 selesai menurut kriteria selesainya | Potong langkah 1. Sisa Sprint 2 dikerjakan Sabtu pagi sebelum Sprint 3 |
| 2 | Akhir Sabtu 5 Des | Sprint 4 selesai menurut kriteria selesainya | Potong langkah 2. Bila Sprint 4 masih belum jalan, langkah 4: lapor dan selesaikan Sprint 4 dulu pada Minggu pagi |

## 6. Jalur paralel milik Sabira

Bukan tugas Claude. Dicatat sebagai ketergantungan.

| Pekerjaan | Butuh dari sistem | Paling lambat |
|---|---|---|
| Naskah Bab 4 dan 5 | Bukti per sprint (bagian 4) dan hasil test nyata | Masuk Turnitin 8 Des |
| Skenario black box per use case | Daftar layar dan aturan dari PRD (sudah ada) | Siap sebelum 7 Des |
| Persiapan UAT | Sistem beku dan stabil, akun demo, data uji fiktif | 7 Des malam |
| Pengecekan Turnitin | Naskah selesai | Diserahkan 8 Des **[Perlu Validasi Dosen]** |
| D-1 sampai D-6 | Jawaban Sabira | D-1 dan D-2 malam ini, D-3 Jumat pagi, D-4 Sabtu pagi, D-5 dan D-6 Minggu pagi |

Ketergantungan kunci: sistem harus beku dan stabil sebelum UAT 8 Desember.

Catatan tanggal: PRD bagian Constraints menulis naskah masuk Turnitin sekitar 6 sampai 7 Desember. Jadwal ini memakai 8 Desember. Dengan waktu proses sampai 5x24 jam, hasil Turnitin bisa baru keluar 13 Desember, sehari sebelum pendaftaran.

## 7. Bukti Bab 4

Ringkasan dari bagian 4. Semua hasil dicatat apa adanya. Tangkapan layar memakai data fiktif.

| Sprint | Layar | Data uji | Hasil pengujian |
|---|---|---|---|
| 0 | Daftar tabel di Neon | Seeder master | Keluaran `migrate:fresh --seed`, `php artisan test` |
| 1 | Login, galat login, dashboard dan menu tiap peran | 3 akun demo | Test login dan akses |
| 2 | Daftar, form, galat, detail, unduhan, 403 | Cavet fiktif dua satuan | Test cavet dan dokumen |
| 3 | Verifikasi, dialog kembalikan dan tolak, sisa hari, riwayat | Cavet di tiap status | Test transisi dan hari kerja |
| 4 | Verifikasi akhir, penetapan, NPV, data veteran, alasan TMS per peran | Cavet MS dan TMS, beberapa kategori | Test NPV dan alasan TMS |
| 5 | Dashboard tiap peran, filter, tabel provinsi | Veteran fiktif lintas provinsi | Test angka dashboard dan query pembanding |
| 6 | Cari veteran, pengajuan, verifikasi, penetapan, riwayat | Veteran meninggal fiktif | Test SC-03 |
| 7 | Sesuai skenario black box | Sesuai skenario | Tabel black box dan UAT |
