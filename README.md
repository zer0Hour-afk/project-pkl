# SIREMON

SIREMON adalah **Sistem Informasi Rekapitulasi dan Monitoring** untuk mengelola data tujuan, program, kegiatan, sub kegiatan, target dan realisasi triwulanan, serta laporan.

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi PHP yang diperlukan Laravel.
- Composer.
- Node.js dan npm.
- MySQL untuk penggunaan aplikasi dan fitur unduhan backup.

## Instalasi

1. Pasang dependensi dan siapkan konfigurasi:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   npm install
   ```

2. Buat database MySQL, lalu atur `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.

3. Isi kredensial admin awal di `.env` sebelum menjalankan seeder:

   ```dotenv
   SIREMON_ADMIN_NAME="Administrator"
   SIREMON_ADMIN_EMAIL="admin@example.com"
   SIREMON_ADMIN_PASSWORD="gunakan-password-kuat-minimal-12-karakter"
   ```

   Gunakan password unik yang kuat dan jangan membagikan atau memasukkan file `.env` ke version control. Seeder tidak membuat akun dengan kredensial bawaan. Jika email tersebut sudah dipakai akun non-admin, pilih email admin yang berbeda.

4. Jalankan migrasi, buat akun admin, dan build aset:

   ```powershell
   php artisan migrate --seed
   npm run build
   ```

5. Jalankan aplikasi untuk pengembangan lokal:

   ```powershell
   php artisan serve
   ```

   Buka URL yang ditampilkan Artisan. Admin dapat membuat akun operator dan pimpinan dari menu **Pengguna**; pendaftaran publik dinonaktifkan.

## Peran pengguna

- **Admin** mengelola pengguna, data, impor CSV, audit, dan unduhan backup.
- **Operator** mengelola data operasional.
- **Pimpinan** hanya dapat melihat dashboard, data, dan laporan.

Pembatasan peran ditegakkan pada route server. Riwayat perubahan dapat dilihat oleh admin pada menu audit.

## Impor CSV

Impor tersedia untuk admin pada menu **Impor CSV**. Unduh template dari halaman tersebut dan pertahankan nama serta urutan header. Aplikasi menerima CSV hingga 10 MB dan maksimal 2.000 baris data per file; delimiter koma, titik koma, atau tab didukung.

Impor dilakukan per jenis data dengan urutan berikut, karena setiap file membutuhkan data induknya:

1. Tujuan
2. Program (membutuhkan `tujuan_kode`)
3. Kegiatan (membutuhkan `program_kode`)
4. Sub kegiatan (membutuhkan `kegiatan_kode`)
5. Target dan realisasi triwulan (membutuhkan `sub_kegiatan_kode` dan `tahun`)

Unggah file untuk melihat pratinjau dan validasi, kemudian pilih terapkan untuk menyimpan. Data pada satu file diproses dalam satu transaksi; kesalahan akan membatalkan seluruh impor file tersebut. Kode yang sudah ada akan diperbarui.

## Backup dan pemulihan database

Admin dapat mengunduh dump SQL MySQL dari menu **Backup Database**. Dump dikirim langsung ke browser dan tidak disimpan di server. Unduhan mencakup tabel dan data database, tetapi **tidak** mencakup file aplikasi, `.env`, atau file lain di penyimpanan. Simpan salinan backup di lokasi aman yang terpisah dari server.

Untuk pemulihan, gunakan MySQL Workbench atau klien `mysql` pada database tujuan yang tepat. Contoh dengan klien MySQL:

```text
mysql -u USER -p NAMA_DATABASE < siremon-backup-TANGGAL-JAM.sql
```

Dump berisi perintah untuk menghapus dan membuat ulang tabel yang dibackup. Pemulihan dapat mengganti data pada tabel dengan nama yang sama; uji terlebih dahulu pada database terpisah dan pastikan targetnya benar. Aplikasi belum menyediakan pemulihan satu-klik. Buat cadangan file aplikasi dan konfigurasi secara terpisah serta verifikasi backup sebelum mengandalkannya.

## Pemeriksaan

```powershell
php artisan test
npm run build
php artisan view:cache
php artisan route:list --except-vendor
```
