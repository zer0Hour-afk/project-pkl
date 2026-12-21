# SIREMON

SIREMON adalah **Sistem Informasi Rekapitulasi dan Monitoring** untuk mengelola data tujuan, program, kegiatan, subkegiatan, target dan realisasi triwulanan, serta laporan.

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

Halaman awal `/` langsung membuka dashboard untuk pengguna yang sudah masuk; pengguna yang belum masuk diarahkan ke halaman login. Hanya admin yang dapat menghapus akun sendiri dari halaman profil. Operator dan pimpinan tidak melihat form penghapusan akun.

Admin dapat menutup atau membuka periode tahun-triwulan dari halaman **Triwulan**. Operator melihat pemberitahuan; isian triwulan yang ditutup hanya-baca dan server mengabaikan perubahan untuk periode tersebut. Admin tetap dapat melakukan koreksi. Aksi penguncian tercatat di Riwayat Perubahan.

Realisasi tahunan memakai nilai dari triwulan dengan nomor tertinggi yang sudah dilaporkan, bukan menjumlahkan realisasi antartriwulan. Data tanpa `reported_at` tidak dihitung sebagai laporan. Dashboard juga menampilkan cakupan pelaporan agar rata-rata yang hanya berasal dari sebagian subkegiatan terlihat konteksnya. Laporan **Belum Mencapai Target** membandingkan nilai tahunan terakhir yang dilaporkan dengan target tahunan; subkegiatan yang belum melapor tidak dianggap bernilai nol.

Target triwulan atau target tahunan bernilai nol atau belum diisi ditampilkan sebagai **Tidak ada target** atau **-**. Subkegiatan tersebut dikeluarkan dari rata-rata dashboard dan agregasi laporan sehingga tidak menghasilkan capaian 100% atau mengubah pembilang realisasi.

Waktu `reported_at` hanya ditetapkan saat realisasi diisi dan tidak diperbarui ketika hanya keterangan atau faktor laporan yang disimpan. Pengingat triwulan hanya dibuat untuk subkegiatan yang memiliki target pada triwulan tersebut. Capaian Program dan Sasaran Strategis dihitung sebagai rata-rata capaian subkegiatan, bukan pembagian total realisasi terhadap total target.

Kolom tahun subkegiatan wajib diisi pada form dan impor CSV. Migrasi database juga menjadikan kolom `tahun` tidak boleh kosong.

Kode data awal menggunakan pola `SIREMON-2026-...`; segmen `PILOT` pada kode lama dihapus melalui migrasi tanpa mengubah relasi antar data.

## Impor CSV

Impor tersedia untuk admin pada menu **Impor CSV**. Unduh template dari halaman tersebut dan pertahankan nama serta urutan header. Aplikasi menerima CSV hingga 10 MB dan maksimal 2.000 baris data per file; delimiter koma, titik koma, atau tab didukung.

Impor dilakukan per jenis data dengan urutan berikut, karena setiap file membutuhkan data induknya:

1. Tujuan
2. Program (membutuhkan `tujuan_kode`)
3. Kegiatan (membutuhkan `program_kode`)
4. Subkegiatan (membutuhkan `kegiatan_kode`)
5. Target dan realisasi triwulan (membutuhkan `sub_kegiatan_kode` dan `tahun`)

Unggah file untuk melihat pratinjau dan validasi, kemudian pilih terapkan untuk menyimpan. Data pada satu file diproses dalam satu transaksi; kesalahan akan membatalkan seluruh impor file tersebut. Kode yang sudah ada akan diperbarui.

Template subkegiatan menyediakan kolom tambahan `penanggung_jawab` dan `link_bukti_dukung`. Template triwulan menyediakan `faktor_penghambat`, `faktor_pendorong`, dan `rekomendasi`. File dengan header template lama tetap dapat diimpor; kolom tambahan yang tidak disertakan tidak akan menghapus nilai yang sudah tersimpan.

Kolom target wajib berisi angka. Nilai `N/A` pada kolom angka dan galat spreadsheet seperti `#VALUE!` ditolak saat pratinjau. Kolom realisasi boleh kosong untuk menandai bahwa periode belum dilaporkan.

Isian faktor dan rekomendasi dapat dilengkapi pada form triwulan. Penanggung jawab dan tautan bukti dukung diisi pada form subkegiatan. Laporan **Bahan E-SAKIP** menyajikan isian tersebut per triwulan; tautan bukti dapat dibuka dari laporan.

## Backup dan pemulihan database

Admin dapat mengunduh dump SQL MySQL dari menu **Backup Database**. Dump dikirim langsung ke browser dan tidak disimpan di server. Unduhan mencakup tabel dan data database, tetapi **tidak** mencakup file aplikasi, `.env`, atau file lain di penyimpanan. Simpan salinan backup di lokasi aman yang terpisah dari server.

Untuk pemulihan, gunakan MySQL Workbench atau klien `mysql` pada database tujuan yang tepat. Contoh dengan klien MySQL:

```text
mysql -u USER -p NAMA_DATABASE < siremon-backup-TANGGAL-JAM.sql
```

Dump berisi perintah untuk menghapus dan membuat ulang tabel yang dibackup. Pemulihan dapat mengganti data pada tabel dengan nama yang sama; uji terlebih dahulu pada database terpisah dan pastikan targetnya benar. Aplikasi belum menyediakan pemulihan satu-klik. Buat cadangan file aplikasi dan konfigurasi secara terpisah serta verifikasi backup sebelum mengandalkannya.

Backup terjadwal dijalankan oleh scheduler Laravel pada pukul 02:00 dan disimpan di `storage/app/backups` secara bawaan. Jadwal, retensi, dan lokasi dapat diubah melalui `SIREMON_BACKUP_TIME`, `SIREMON_BACKUP_RETENTION`, dan `SIREMON_BACKUP_PATH`. Hasil backup tercatat di halaman **Impor dan Backup** serta Riwayat Perubahan. Jika backup gagal atau pengiriman notifikasi gagal, kesalahan ditampilkan pada pemantauan.

Pengingat realisasi triwulan dijalankan setiap hari pada pukul 08:00. Pengingat dibuat H-3, H-1, pada jatuh tempo, dan setiap tujuh hari setelah terlambat. Notifikasi muncul dalam aplikasi dan dikirim melalui email kepada admin serta operator. Pengaturan dapat diubah melalui `SIREMON_REMINDER_TIME` dan `SIREMON_REMINDER_EMAIL_ENABLED`. Pengingat tidak dikirim untuk periode yang sudah ditutup atau subkegiatan tanpa target pada triwulan tersebut.

## Pemeriksaan

```powershell
php artisan test
npm run build
php artisan view:cache
php artisan route:list --except-vendor
```
