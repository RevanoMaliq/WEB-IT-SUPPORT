# Panduan Instalasi & Deployment — Smile IT Center

Aplikasi berjalan di **server lokal kantor 24/7** dan diakses lewat **LAN / VPN** saja.
Rekomendasi: **Ubuntu Server 24.04 LTS** + Nginx + PHP-FPM 8.3 + MariaDB. Alternatif Windows ada di bagian B.

Spesifikasi minimum server: 2 core, 4 GB RAM, 40 GB disk (lebih untuk lampiran), IP static di LAN.

---

## A. Ubuntu Server 24.04 (direkomendasikan)

### 1. Paket sistem
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mariadb-server unzip git curl \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-gd php8.3-intl php8.3-bcmath
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```
Node.js **tidak wajib** — aset tampilan sudah ter-build di `public/build`.

### 2. Database
```bash
sudo mysql_secure_installation
sudo mysql -e "CREATE DATABASE smile_it_center CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'smileit'@'localhost' IDENTIFIED BY 'PASSWORD_DB_KUAT';
GRANT ALL PRIVILEGES ON smile_it_center.* TO 'smileit'@'localhost'; FLUSH PRIVILEGES;"
```

### 3. Pasang aplikasi
```bash
sudo mkdir -p /var/www && cd /var/www
sudo unzip /path/smile-it-center.zip -d /var/www/      # atau git clone
sudo chown -R $USER:www-data /var/www/smile-it-center
cd /var/www/smile-it-center

composer install --no-dev --optimize-autoloader
cp .env.example .env
nano .env        # isi APP_URL, DB_PASSWORD, ALLOWED_IPS, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan key:generate
php artisan vault:key            # buat VAULT_KEY → SALIN & SIMPAN OFFLINE
php artisan migrate --seed --force
```
Seeder membuat: 4 lokasi (Ngagel, Rungkut, MSI, SMK), kategori perangkat, kategori & artikel KB awal (handbook), dan **akun Administrator IT pertama**
(email `ADMIN_EMAIL`, password `ADMIN_PASSWORD`; bila kosong password acak ditampilkan sekali di terminal). Akun ini wajib ganti password saat login pertama.
Setelah login, hapus nilai `ADMIN_PASSWORD` dari `.env`.

### 4. Izin folder & optimasi
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
sudo chmod 640 .env && sudo chown $USER:www-data .env
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

### 5. Nginx
```bash
sudo cp deploy/nginx-smile-it-center.conf /etc/nginx/sites-available/smile-it-center
sudo ln -s /etc/nginx/sites-available/smile-it-center /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```
Atur juga PHP untuk upload: di `/etc/php/8.3/fpm/php.ini` set `upload_max_filesize = 20M`, `post_max_size = 210M`, lalu `sudo systemctl restart php8.3-fpm`.

### 6. Batasi akses hanya LAN/VPN (wajib)
Lakukan minimal salah satu, idealnya semua:
1. **Firewall server:**
   ```bash
   sudo ufw allow from 192.168.10.0/24 to any port 80   # ulangi untuk tiap subnet kantor & VPN
   sudo ufw allow OpenSSH && sudo ufw enable
   ```
2. **Nginx** – aktifkan blok `allow ... ; deny all;` di file konfigurasi.
3. **Aplikasi** – isi `ALLOWED_IPS` di `.env` (format CIDR, dipisah koma), lalu `php artisan config:cache`.
4. **MikroTik** – jangan buat port-forward ke server dari internet; akses dari luar hanya lewat VPN.
5. **WiFi kantor untuk scan QR** – karyawan membuka form lapor dari HP lewat WiFi kantor, jadi subnet WiFi (mis. `192.168.88.0/24`) harus ikut diizinkan di firewall / `ALLOWED_IPS` / Nginx.

### 6a. Alamat server untuk label QR (wajib sebelum mencetak label)
QR code di stiker berisi alamat `APP_URL` (atau `QR_BASE_URL`) + `/lapor/p/<kode>`. Karena itu:
- Server harus punya **IP tetap** (atur static IP atau *DHCP lease → Make Static* di MikroTik). Bila IP server berubah, semua stiker harus dicetak ulang.
- Lebih baik lagi pakai nama DNS lokal agar server bisa diganti tanpa cetak ulang, mis. di MikroTik: `/ip dns static add name=it.smile address=192.168.10.5` lalu `APP_URL=http://it.smile` (HP harus memakai DNS dari MikroTik — default bila memakai DHCP MikroTik).
- Jangan memakai `localhost`, `127.0.0.1`, atau `*.test` (Laragon) — tidak bisa dibuka dari HP. `php artisan smileit:check` memperingatkan hal ini.
- Uji dulu: buka `http://<alamat>/lapor` dari HP yang tersambung WiFi kantor sebelum mencetak label massal.

Opsional HTTPS di LAN: gunakan sertifikat internal (mis. mkcert / CA internal), lalu set `SESSION_SECURE_COOKIE=true`.

### 7. Backup otomatis
```bash
sudo mkdir -p /var/backups/smile-it-center && sudo chown www-data /var/backups/smile-it-center
sudo crontab -u www-data -e
# tambahkan:
30 1 * * * /var/www/smile-it-center/scripts/backup.sh >> /var/backups/smile-it-center/backup.log 2>&1
```
Backup berisi dump database, folder `storage/app/private` (lampiran/foto), dan `.env`. Simpan 30 hari (ubah `KEEP_DAYS`).
**Salin backup secara berkala ke perangkat lain** (NAS kantor lain / HDD eksternal terenkripsi). Uji restore minimal 3 bulan sekali.

**Restore:**
```bash
gunzip < database.sql.gz | mysql -u smileit -p smile_it_center
tar -xzf storage-private.tar.gz -C /var/www/smile-it-center/storage/app
# pastikan APP_KEY & VAULT_KEY di .env sama dengan env.backup
php artisan config:cache
```

Alternatif lintas OS (Linux & Windows): `php artisan smileit:backup` menghasilkan satu file ZIP berisi `database.sql`, `env.backup`, dan `storage-private/`. Cron: `30 1 * * * cd /var/www/smile-it-center && php artisan smileit:backup >> storage/logs/backup.log 2>&1`

### 8. Server tetap hidup 24/7
- Nginx, PHP-FPM, MariaDB otomatis berjalan saat boot (`systemctl is-enabled nginx php8.3-fpm mariadb`).
- Pasang UPS dan atur BIOS *Restore on AC power loss = On*.
- Aplikasi tidak butuh queue worker atau scheduler.

### 9. Update versi aplikasi
```bash
cd /var/www/smile-it-center
php artisan down
./scripts/backup.sh
# salin file versi baru (kecuali .env dan storage/)
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan smileit:check
php artisan up
```

---

## B. Windows Server / Windows 10–11 (alternatif)
1. Instal **Laragon Full** (sudah berisi Apache/Nginx, PHP 8.3, MySQL, Composer). Pastikan versi PHP ≥ 8.3 dan ekstensi `gd, zip, intl, mbstring, pdo_mysql` aktif.
2. Ekstrak aplikasi ke `C:\laragon\www\smile-it-center`.
3. Buka *Terminal* Laragon di folder tersebut, jalankan langkah A.3 (tanpa `sudo`/`chown`).
4. Arahkan document root ke folder `public`: Laragon *Menu → Preferences → General → Document Root* = `C:\laragon\www\smile-it-center\public`, lalu *Reload*. Dengan begitu aplikasi terbuka di `http://<IP-komputer>/` dari perangkat lain (virtual host `smile-it-center.test` hanya bisa dibuka dari komputer itu sendiri, tidak dari HP). Cek IP dengan `ipconfig`, isi `APP_URL=http://<IP>` di `.env`, lalu `php artisan config:cache`. Izinkan Apache di Windows Firewall (Private network).
5. Laragon: aktifkan *Run Laragon when Windows starts* dan *Start All automatically*.
6. Windows Firewall: izinkan port 80 hanya dari subnet kantor/VPN (*Inbound Rules → Scope → Remote IP*).
7. **Batas upload PHP** (wajib, bawaan PHP hanya 2 MB): Laragon *Menu → PHP → php.ini*, ubah `upload_max_filesize = 20M` dan `post_max_size = 100M`, simpan, lalu *Stop* → *Start All*.
8. Cek kesiapan: `php artisan smileit:check` — semua baris harus `[OK]` (peringatan `[CEK]` dibaca dan dinilai).
9. Backup otomatis: isi `MYSQLDUMP_PATH` (mis. `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe`) dan `BACKUP_PATH` di `.env`, jalankan `php artisan config:cache`, lalu buat *Task Scheduler* harian:
   - Program: `C:\laragon\bin\php\php-8.3.x-Win32-vs16-x64\php.exe` (sesuaikan versi)
   - Argumen: `artisan smileit:backup`
   - Start in: `C:\laragon\www\smile-it-center`
   - Centang *Run whether user is logged on or not*.
   Uji sekali manual dan pastikan file ZIP muncul. Salin backup berkala ke perangkat lain.

---

## C. Akun & hak akses awal
1. Login sebagai Administrator IT → ganti password.
2. *Pengaturan → Pengguna & Hak Akses*: buat akun Staff IT dan Management (centang *wajib ganti password*).
3. *Master Data*: lengkapi alamat/PIC lokasi, tambah kategori bila perlu.
4. Mulai input: inventaris → IP & koneksi VPN → kredensial ke vault → jadwal maintenance rutin.

## D. Troubleshooting
| Gejala | Solusi |
|---|---|
| Halaman 500 / putih | `tail -f storage/logs/laravel-*.log`; pastikan izin `storage` & `bootstrap/cache` milik `www-data` |
| "VAULT_KEY belum diatur" | Jalankan `php artisan vault:key` lalu `php artisan config:cache`. Jangan buat ulang kunci bila vault sudah berisi data |
| Password vault tidak bisa dibuka setelah pindah server | `VAULT_KEY` di `.env` berbeda — kembalikan dari `env.backup` |
| 403 "Akses hanya diizinkan dari jaringan internal" | IP klien belum masuk `ALLOWED_IPS` |
| "Halaman kedaluwarsa" / 419 | Sesi habis atau tab dibuka terlalu lama. Muat ulang halaman lalu kirim lagi; data yang diketik tetap tersimpan di form |
| "Ukuran data yang dikirim terlalu besar" | Naikkan `upload_max_filesize=20M` & `post_max_size=100M` di php.ini lalu restart; cek dengan `php artisan smileit:check` |
| Upload gagal (413) | Naikkan `client_max_body_size` (Nginx) dan `upload_max_filesize`/`post_max_size` (PHP) |
| Tampilan tanpa style | Folder `public/build` tidak ikut tersalin — salin ulang atau jalankan `npm ci && npm run build` |
| Perubahan `.env` tidak berlaku | `php artisan config:cache` |
