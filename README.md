# SISDAVET

Sistem Informasi Terpusat Data Veteran. Proyek skripsi S1 Sistem Informasi, UPN "Veteran" Jakarta.

Acuan: `docs/PRD.md` (kebutuhan), `docs/erd32.puml` (skema), `docs/DESIGN.md` (tampilan), `docs/MILESTONES.md` (jadwal).

## Stack

- Laravel 13 (terpasang 13.45.0)
- PHP 8.3 dengan ekstensi `pdo_pgsql`
- PostgreSQL di Neon
- Blade dan Tailwind CSS v4, font Public Sans (lokal lewat npm)
- Node.js 22.12 atau lebih baru (syarat Vite 8)

## Menjalankan di laptop

1. `composer install` lalu `npm install`.
2. Salin `.env.example` menjadi `.env`, lalu isi koneksi Neon. Pakai host direct (tanpa `-pooler`) dan `sslmode=require`.
3. `php artisan key:generate`
4. `php artisan migrate:fresh --seed` untuk membangun ulang database dari nol beserta data master dan data demo.
5. `npm run build` lalu `php artisan serve`.

## Pengujian

Pengujian menghapus dan membangun ulang seluruh tabel. Karena itu pengujian WAJIB memakai database Neon terpisah.

1. Salin `.env.testing.example` menjadi `.env.testing`, lalu isi dengan branch atau database Neon khusus pengujian.
2. `php artisan key:generate --env=testing`
3. `php artisan test`

Pengujian menolak berjalan bila `.env.testing` tidak ada, atau bila isinya menunjuk database yang sama dengan `.env`.

## Akun demo

Data demo seluruhnya fiktif dan hanya untuk dijalankan di laptop. Seeder demo menolak berjalan di lingkungan produksi. Jangan memakai kata sandi ini di server yang dapat diakses publik.

| Username | Peran | Satuan | Kata sandi |
|---|---|---|---|
| `admin.pusat` | Admin Pusat | Pusat Veteran (contoh) | `demo12345` |
| `operator.tp1` | Operator TP-I | TP-I Jawa Barat (contoh) | `demo12345` |
| `operator.tp2` | Operator TP-II | TP-II Bandung (contoh) | `demo12345` |

## Catatan data master

- Provinsi dibaca dari `data/npv_wilayah.csv` tanpa koreksi kode. Kode wilayah tidak unik per provinsi. [Perlu Validasi Pusvet]
- Awalan NPV kategori memakai nilai PRD (AD 21, AL 22, AU 23, Polri 24). Berbeda dengan CSV. [Perlu Validasi Pusvet]
- Format NPV `XX.XXX.XXX`, disimpan tanpa titik. Panjang nomor urut ada di `config/sisdavet.php`. [Perlu Validasi Pusvet]
- Daftar jenis dokumen mengikuti Appendix D PRD. [Perlu Validasi Pusvet]
