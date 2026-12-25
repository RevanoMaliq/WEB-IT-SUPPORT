# Upgrade Smile IT Center ke v1.2 (Laragon, Windows)

Untuk instalasi v1.0 atau v1.1 yang sudah berjalan di `C:\laragon\www\smile-it-center`. Perkiraan waktu: 10–15 menit. Data lama (inventaris, vault, lampiran) tetap aman.

## Server yang memakai Git (cara singkat)
Bila aplikasi di server dipasang dengan `git clone`, abaikan langkah 1–4 di bawah. Jalankan ini satu per satu di Terminal Laragon:
```bat
cd C:\laragon\www\smile-it-center
php artisan smileit:backup
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan smileit:check
php artisan up
```
Jangan lewati `composer install` (library QR) dan `npm run build` (tampilan); keduanya tidak ikut di Git. Jika satu perintah gagal, berhenti dan catat pesannya sebelum lanjut.

## 0. Yang berubah
**Tampilan baru** (fungsi, data, dan alamat halaman tetap sama; tidak ada perubahan database)
- Mode gelap sebagai bawaan. Tombol matahari/bulan di kanan atas mengganti ke mode terang; pilihan diingat di browser masing-masing.
- Lima menu utama langsung terlihat, sisanya di *Menu lainnya*. Di HP ada menu bawah.
- Dashboard: peta perangkat per lokasi dan masalah aktif menurut status. Tombol *Catat* di kanan atas untuk mencatat masalah, aktivitas, maintenance, atau perangkat baru.
- Kolom cari: tekan `/` lalu ketik nama menu atau kata yang dicari.
- Form lapor karyawan dibagi tiga langkah; isiannya tidak berubah.

**v1.2**
- **Label QR per perangkat:** cetak stiker QR dari *Inventaris → Cetak Label QR*. Karyawan scan dengan HP → form lapor terbuka tanpa login, perangkat & lokasi sudah terisi.
- Form lapor dipersingkat: wajib **nama + No. HP/WA** (divalidasi), divisi & judul opsional. Nama/HP diingat di HP karyawan.
- Detail tiket di sisi IT: tombol telepon & WhatsApp ke pelapor; tiket dari QR tertaut ke riwayat perangkat.

**v1.1** (sudah termasuk bila Anda langsung dari v1.0)
- **Fitur baru: Tiket Karyawan** — karyawan melapor masalah IT lewat `http://<alamat>/lapor` tanpa login, dapat nomor tiket + PIN untuk cek status dan membalas.
- Perbaikan sebelum deploy: tombol kirim terkunci setelah diklik (cegah dobel simpan/419), pesan error 419/403/404/500 berbahasa Indonesia, data form tidak hilang saat sesi habis, pesan validasi berbahasa Indonesia, foto besar otomatis dikecilkan sebelum upload, batas upload menyesuaikan php.ini, kode ISS/aset tidak bentrok saat disimpan bersamaan, status Selesai wajib ada solusi, lampiran berbahaya (SVG/HTML) tidak dibuka langsung di browser, lampiran draft KB tersembunyi dari Management, lokasi nonaktif tetap tampil di data lama, peringatan bila VAULT_KEY hilang.
- Perintah baru: `php artisan smileit:check` (cek kesiapan server) dan `php artisan smileit:backup` (backup satu klik).

## 1. Backup dulu (wajib)
Buka **Terminal Laragon** (Menu → Terminal):
```bat
cd C:\laragon\www\smile-it-center
mkdir C:\backup-smileit
mysqldump -u root smile_it_center > C:\backup-smileit\sebelum-v1.2.sql
copy .env C:\backup-smileit\env.backup
xcopy storage\app\private C:\backup-smileit\private /E /I
```
(Sesuaikan user/nama database dengan isi `DB_USERNAME` / `DB_DATABASE` di `.env`; tambahkan `-p` bila ada password.)

## 2. Mode perawatan
```bat
php artisan down
```

## 3. Salin file versi baru
1. Ekstrak `smile-it-center-v1.2-lengkap.zip` ke folder sementara, mis. `C:\temp\v12`.
2. Salin **semua isi** `C:\temp\v12\smile-it-center\` ke `C:\laragon\www\smile-it-center\` dan pilih *Replace*, **KECUALI**:
   - file `.env` (jangan ditimpa — berisi APP_KEY & VAULT_KEY),
   - folder `storage\` (berisi lampiran & log).
   Cara paling aman dari Terminal Laragon:
   ```bat
   robocopy C:\temp\v12\smile-it-center C:\laragon\www\smile-it-center /E /XD C:\temp\v12\smile-it-center\storage /XF .env
   ```
   Perbaikan tombol login yang sebelumnya diubah manual sudah termasuk, jadi boleh ditimpa.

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

## 5b. Alamat untuk QR (wajib sebelum mencetak label)
QR berisi alamat `APP_URL` di `.env`. Alamat `smile-it-center.test` / `localhost` **tidak bisa dibuka dari HP**.
1. Laragon *Menu → Preferences → General → Document Root* = `C:\laragon\www\smile-it-center\public` → *Reload*.
2. Cek IP komputer: `ipconfig` (mis. `192.168.10.5`). Sebaiknya jadikan IP tetap (static / DHCP reservation di MikroTik).
3. Di `.env`: `APP_URL=http://192.168.10.5` (sesuaikan), lalu `php artisan config:cache`.
4. Izinkan Apache di Windows Firewall bila muncul prompt. Uji dari HP di WiFi kantor: buka `http://192.168.10.5/lapor`.
5. Bila memakai `ALLOWED_IPS`, tambahkan subnet WiFi kantor agar HP karyawan bisa membuka form.

## 6. Cek kesiapan & aktifkan lagi
```bat
php artisan smileit:check
php artisan up
```
Semua baris idealnya `[OK]`. `[GAGAL]` wajib diperbaiki (petunjuk tertulis di sebelahnya). `[CEK]` = peringatan; contoh yang wajar di laptop uji: `APP_DEBUG` masih true atau `ALLOWED_IPS` kosong — untuk server kantor ubah `APP_ENV=production`, `APP_DEBUG=false`, isi `ALLOWED_IPS` subnet kantor/VPN, lalu `php artisan config:cache`.

## 7. Coba fitur baru
1. Login → *Inventaris IT → Cetak Label QR* → pilih ukuran → *Cetak / Simpan PDF*. Cetak 1 label dulu, scan dengan kamera HP, kirim tiket uji.
2. Login sebagai admin → menu *Permasalahan & Solusi* ada angka merah → tab *Tiket Karyawan*.
3. Tambah catatan dengan centang *Tampilkan ke pelapor* → cek dari `/lapor` dengan nomor + PIN.
4. Setelah lancar, cetak label untuk semua perangkat (filter per lokasi) di kertas stiker A4, skala 100%, lalu tempel.
5. Bagikan juga link `/lapor` ke karyawan (mis. shortcut di desktop / grup WA internal). Link hanya bisa diakses dari jaringan kantor/VPN.

## 8. (Opsional) Backup otomatis harian
Tambahkan ke `.env` lalu `php artisan config:cache`:
```
BACKUP_PATH=D:\Backup\smile-it-center
MYSQLDUMP_PATH=C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe
BACKUP_KEEP_DAYS=30
```
(Sesuaikan versi MySQL di folder `C:\laragon\bin\mysql\`.) Uji: `php artisan smileit:backup`. Lalu buat Task Scheduler harian — lihat `docs/INSTALASI-DEPLOYMENT.md` bagian B.

## Jika ada masalah
- Kembalikan: `php artisan down`, salin lagi file versi lama, `mysql -u root smile_it_center < C:\backup-smileit\sebelum-v1.2.sql`, `php artisan optimize:clear`, `php artisan up`.
- Lihat log: `storage\logs\laravel-*.log`.
