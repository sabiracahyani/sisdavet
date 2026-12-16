# CLAUDE.md

Sistem Informasi Terpusat Data Veteran (skripsi S1 Sistem Informasi, UPN "Veteran" Jakarta). Aplikasi web Laravel untuk alur cavet sampai veteran (NPV) dan pengajuan ahli waris, dengan tiga peran: Operator TP-II, Operator TP-I, Admin Pusat.

Tenggat pendaftaran: 14 Desember 2026. Kode dibekukan 6 Desember 2026. Setelah itu (UAT 7 sampai 11 Desember) hanya perbaikan bug, tanpa fitur baru. Prioritas: selesai dan bisa dipertahankan, bukan canggih.

## Sumber kebenaran

1. `docs/PRD.md` adalah acuan utama. Baca bagian yang relevan sebelum mengerjakan fitur (FR, BR, matriks status, Appendix B sampai D).
2. `docs/erd33.puml` dan `docs/erd33.png` adalah skema basis data. Appendix B PRD adalah versi teksnya.
3. Bila dua dokumen bertentangan, berhenti dan tanyakan. Jangan memilih sendiri.
4. Butir bertanda `[Perlu Validasi Dosen]` atau `[Perlu Validasi Pusvet]` belum final. Pakai nilai bawaan di PRD, beri komentar `// TODO validasi: Q-xx`, dan jangan mengeraskan aturannya secara permanen.

## Aturan kerja

- Kerjakan satu sprint dalam satu waktu. Jangan membangun seluruh sistem sekaligus.
- Jangan menambah fitur, tabel, kolom, peran, atau status di luar PRD. Bila menurutmu perlu, usulkan dulu beserta alasannya.
- Jangan mengubah aturan bisnis atau alur. Bila alur terasa janggal, laporkan sebagai temuan.
- Pilih solusi paling sederhana. Hindari paket tambahan bila Laravel sudah menyediakannya.
- Jelaskan kode yang sulit dengan komentar singkat. Setelah tiap sprint, tulis ringkasan: apa yang selesai, apa yang belum, cara mengujinya.
- Jangan mengarang hasil pengujian. Laporkan apa adanya, termasuk yang gagal.
- Jangan membuat data veteran asli. Seeder dan data demo memakai data fiktif.

## Stack

- Laravel 13 (terpasang 13.45.0), PHP 8.3, ekstensi `pdo_pgsql`.
- PostgreSQL di Neon. Pengembangan berjalan lokal. Deploy ke Vercel dijadwalkan Senin 7 Desember 2026, setelah pembekuan kode. Karena itu session memakai driver `cookie`, dan berkas unggahan memakai disk yang bisa dialihkan lewat konfigurasi (penyimpanan objek di produksi). Seeder demo tidak dijalankan di produksi.
- Tampilan: Blade dan Tailwind CSS. Tanpa SPA, tanpa React, tanpa Livewire kecuali diputuskan bersama.
- Login memakai `username` dan kata sandi. Tidak ada registrasi publik. Bila memakai Laravel Breeze, hapus registrasi dan lupa kata sandi lewat email.
- Pengujian: PHPUnit (feature test) untuk alur utama.

## Perintah

```
php artisan migrate:fresh --seed     # bangun ulang database dari nol
php artisan test                      # jalankan pengujian
php artisan route:list                # periksa rute dan middleware
```

Koneksi Neon: untuk migration pakai connection string langsung (non-pooled) dengan `sslmode=require`. Jangan commit `.env`. Sediakan `.env.example` tanpa rahasia.

## Konvensi basis data

- Nama tabel tunggal, snake_case, sama persis dengan ERD (`cavet`, `veteran`, `jenis_veteran`, dan seterusnya).
- Karena nama tabel tunggal, setiap model wajib punya `protected $table = '...'`, dan setiap migration memakai `constrained('nama_tabel')` secara eksplisit.
- Semua tabel punya `id`, `created_at`, `updated_at`. Tabel riwayat hanya `created_at`. `deleted_at` hanya di `cavet`.
- Postgres tidak membuat indeks otomatis pada kolom FK. Buat indeks sesuai daftar di Appendix B PRD.
- Indeks unik parsial pada `cavet.nik` untuk pendaftaran aktif dibuat dengan `DB::statement` di migration. Daftar status final mengikuti Q-02.
- Enum disimpan sebagai string dan dipetakan ke backed enum PHP. Jangan memakai enum bawaan database.
- Jenis veteran tidak disimpan di `cavet` atau `veteran`. Turunkan lewat `golongan.jenis_veteran_id`.
- Urutan migration: tabel master dulu, lalu pengguna, cavet, dokumen, riwayat, verifikasi, penetapan, veteran, ahli waris.

- `provinsi.kode_npv` tidak unik. Seeder provinsi membaca `data/npv_wilayah.csv`: buang BOM, simpan kode sebagai teks, lewati tiga baris "SEMUA PROVINSI". Jangan mengarang atau mengoreksi kode. Kategori AD, AL, AU, Polri memakai nilai PRD sementara (lihat Q-17).

## Konvensi kode

- Struktur standar Laravel. Logika proses ada di kelas Service (contoh `CavetService`, `PenetapanService`), bukan di controller.
- Validasi di Form Request. Otorisasi di Policy. Jangan menaruh pengecekan peran di Blade saja.
- Cakupan akses mengikuti hierarki satuan: TP-II hanya unitnya, TP-I hanya TP-II di bawahnya, Pusat semuanya. Terapkan sebagai query scope yang dipakai di semua daftar dan detail, dan uji dengan akses ke data di luar cakupan.
- Setiap perubahan status wajib dalam satu `DB::transaction` bersama baris riwayat. Transisi hanya yang ada di matriks alur status PRD. Transisi lain ditolak.
- Penerbitan NPV: `lockForUpdate` pada baris `urutan_npv` di transaksi yang sama dengan penetapan MS. NPV unik di database.
- Berkas unggahan disimpan di storage privat, diunduh lewat rute yang diotorisasi sesuai cakupan satuan. Jangan simpan di folder publik. Validasi tipe dan ukuran.
- Pakai eager loading (`with`) pada daftar karena database jauh. Semua daftar memakai pagination.
- Teks antarmuka berbahasa Indonesia. Nama kelas, variabel, dan kolom mengikuti ERD (Indonesia untuk domain, Inggris untuk istilah teknis Laravel).
- Alasan penolakan TMS hanya boleh terlihat oleh Admin Pusat.

## Tampilan

Bahasa Indonesia. Font Inter. Warna utama #660B05, latar #F7F7F8, kartu putih, border #E5E7EB. Token ada di resources/css/app.css, jangan hardcode warna.
Teks minimal 12px, isi dan tabel 14px. Radius 4px untuk input dan tombol, 8px untuk kartu, tabel, dan dialog, tag status 2px. Bayangan hanya tingkat paling kecil (setara shadow-2xs). Semua kartu memakai kelas `kartu` (sudut 8px, border, bayangan minimal); jangan menulis gaya kartu dengan tangan. Tanpa gradasi, emoji, banner sapaan, dan ikon dekoratif.
Sidebar putih lebar 240px, bergrup, menu sesuai peran. Item aktif latar tint marun. Header halaman berisi judul dan satu kalimat sub-judul, tanpa header bar tambahan.
Halaman daftar selalu berpola: header, toolbar (search, jumlah baris, tombol "Atur ulang"), tabel, footer (jumlah data dan pagination). Chip filter hanya muncul bila filter aktif dan bisa dihapus.
Tabel: baris 44px, kolom Aksi menempel di kanan dan tidak boleh terpotong, tanpa kolom "dibuat pada" kecuali tanggal pengajuan. Aksi utama berupa tautan berlabel ("Lihat"). Aksi hapus atau tolak hanya lewat menu dan ConfirmDialog.
Dashboard: ringkasan satu baris kartu putih terpisah (label, angka besar 30px, keterangan di bawah angka, bisa diklik untuk memfilter) dan tabel. Tanpa ikon, bukan kartu berwarna-warni.
Status selalu tampil sebagai StatusTag dengan teks. Setiap halaman punya state kosong, loading, dan error.
Login: kartu di tengah selebar 400px, logo dan nama sistem, username dan password, "Ingat saya", tombol Masuk. Tanpa gambar, tanpa akun demo.

Rincian token, komponen, dan peta status ada di `docs/DESIGN.md`. Gunakan skill anti-slop sebagai filter. Bila bentrok soal warna, font, atau tata letak, `docs/DESIGN.md` menang. Akhiri setiap sprint yang menyentuh tampilan dengan laporan PASS atau FAIL dari anti-slop. Setiap aksi yang mengubah status memakai konfirmasi dan pesan hasil yang jelas.

## Urutan sprint yang disarankan

0. Instal Laravel, koneksi Neon, migration seluruh 24 tabel, model beserta relasi, seeder data master dan data demo (tanpa logika proses)
1. Login, peran, satuan berhierarki, pembatasan akses
2. Data cavet dan dokumen
3. Verifikasi TP-II dan TP-I, tolak (tanpa kembalikan sejak PRD 1.2), riwayat
4. Verifikasi akhir Pusat, penetapan MS atau TMS, NPV, data veteran
5. Dashboard dan sebaran provinsi
6. Ahli waris (mengulang pola sprint 3 dan 4)
7. Pengujian black box dan UAT terbatas, perbaikan bug

Bila waktu mepet, potong lebih dulu UC-11 (Kelola Akun Operator) dan FR-005. Jangan memotong riwayat status, pembatasan akses, atau penomoran NPV.

## Selesai berarti

Fitur dianggap selesai bila kriteria penerimaan FR terkait di PRD terpenuhi, ada feature test untuk alur utamanya, dan tidak ada transisi status di luar matriks.
