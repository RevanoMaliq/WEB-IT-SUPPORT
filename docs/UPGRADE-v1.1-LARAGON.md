# Upgrade Smile IT Center v1.0 → v1.1 (Laragon, Windows)

Untuk instalasi yang sudah berjalan di `C:\laragon\www\smile-it-center`. Perkiraan waktu: 10–15 menit. Data lama (inventaris, vault, lampiran) tetap aman.

## 0. Yang berubah di v1.1
- **Fitur baru: Tiket Karyawan** — karyawan melapor masalah IT lewat `http://<alamat>/lapor` tanpa login, dapat nomor tiket + PIN untuk cek status dan membalas.
- Perbaikan sebelum deploy: tombol kirim terkunci setelah diklik (cegah dobel simpan/419), pesan error 419/403/404/500 berbahasa Indonesia, data form tidak hilang saat sesi habis, pesan validasi berbahasa Indonesia, foto besar otomatis dikecilkan sebelum upload, batas upload menyesuaikan php.ini, kode ISS/aset tidak bentrok saat disimpan bersamaan, status Selesai wajib ada solusi, lampiran berbahaya (SVG/HTML) tidak dibuka langsung di browser, lampiran draft KB tersembunyi dari Management, lokasi nonaktif tetap tampil di data lama, peringatan bila VAULT_KEY hilang.
- Perintah baru: `php artisan smileit:check` (cek kesiapan server) dan `php artisan smileit:backup` (backup satu klik).

## 1. Backup dulu (wajib)
Buka **Terminal Laragon** (Menu → Terminal):
```bat
cd C:\laragon\www\smile-it-center
mkdir C:\backup-smileit
mysqldump -u root smile_it_center > C:\backup-smileit\sebelum-v1.1.sql
copy .env C:\backup-smileit\env.backup
xcopy storage\app\private C:\backup-smileit\private /E /I
```
(Sesuaikan user/nama database dengan isi `DB_USERNAME` / `DB_DATABASE` di `.env`; tambahkan `-p` bila ada password.)

## 2. Mode perawatan
```bat
php artisan down
```

## 3. Salin file versi baru
1. Ekstrak `smile-it-center-v1.1-lengkap.zip` ke folder sementara, mis. `C:\temp\v11`.
2. Salin **semua isi** `C:\temp\v11\smile-it-center\` ke `C:\laragon\www\smile-it-center\` dan pilih *Replace*, **KECUALI**:
   - file `.env` (jangan ditimpa — berisi APP_KEY & VAULT_KEY),
   - folder `storage\` (berisi lampiran & log).
   Cara paling aman dari Terminal Laragon:
   ```bat
   robocopy C:\temp\v11\smile-it-center C:\laragon\www\smile-it-center /E /XD storage /XF .env
   ```
   Perbaikan tombol login yang sebelumnya diubah manual sudah termasuk di v1.1, jadi boleh ditimpa.

## 4. Update database & cache
```bat
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 5. Naikkan batas upload PHP (sekali saja)
Laragon → *Menu → PHP → php.ini*, cari dan ubah:
```
upload_max_filesize = 20M
post_max_size = 100M
```
Simpan → Laragon *Stop* → *Start All*.

## 6. Cek kesiapan & aktifkan lagi
```bat
php artisan smileit:check
php artisan up
```
Semua baris idealnya `[OK]`. `[GAGAL]` wajib diperbaiki (petunjuk tertulis di sebelahnya). `[CEK]` = peringatan; contoh yang wajar di laptop uji: `APP_DEBUG` masih true atau `ALLOWED_IPS` kosong — untuk server kantor ubah `APP_ENV=production`, `APP_DEBUG=false`, isi `ALLOWED_IPS` subnet kantor/VPN, lalu `php artisan config:cache`.

## 7. Coba fitur baru
1. Buka `http://<alamat>/lapor`, kirim tiket uji → catat nomor & PIN.
2. Login sebagai admin → menu *Permasalahan & Solusi* ada angka merah → tab *Tiket Karyawan*.
3. Tambah catatan dengan centang *Tampilkan ke pelapor* → cek dari `/lapor` dengan nomor + PIN.
4. Bagikan link `/lapor` ke karyawan (mis. shortcut di desktop / grup WA internal). Link hanya bisa diakses dari jaringan kantor/VPN.

## 8. (Opsional) Backup otomatis harian
Tambahkan ke `.env` lalu `php artisan config:cache`:
```
BACKUP_PATH=D:\Backup\smile-it-center
MYSQLDUMP_PATH=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe
BACKUP_KEEP_DAYS=30
```
(Sesuaikan versi MySQL di folder `C:\laragon\bin\mysql\`.) Uji: `php artisan smileit:backup`. Lalu buat Task Scheduler harian — lihat `docs/INSTALASI-DEPLOYMENT.md` bagian B.

## Jika ada masalah
- Kembalikan: `php artisan down`, salin lagi file v1.0, `mysql -u root smile_it_center < C:\backup-smileit\sebelum-v1.1.sql`, `php artisan optimize:clear`, `php artisan up`.
- Lihat log: `storage\logs\laravel-*.log`.
