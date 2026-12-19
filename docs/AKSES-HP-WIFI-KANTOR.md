# Buka Smile IT Center (data asli) dari HP lewat WiFi kantor

Data asli tetap di PC kantor (Laragon). HP cukup tersambung ke **WiFi kantor yang sama**.
Tidak dibuka ke internet → password vault tetap aman.

## Sekali setting di PC kantor
1. Laragon → **Start All**.
2. Cari IP PC: tekan `Windows + R` → ketik `cmd` → Enter → ketik `ipconfig` → Enter.
   Catat **IPv4 Address**, contoh `192.168.10.5`.
3. Buka file `C:\laragon\www\smile-it-center\.env` dengan Notepad, ubah:
   ```
   APP_URL=http://192.168.10.5
   ```
   (pakai IP kamu). Jangan ubah DEMO_MODE (biarkan tidak ada / false).
4. Laragon → **Terminal** → ketik:
   ```
   cd C:\laragon\www\smile-it-center
   php artisan config:cache
   ```
5. Pastikan Apache Laragon melayani folder ini lewat IP: Laragon → **Menu → Preferences → General → Document Root**
   diisi `C:\laragon\www\smile-it-center\public`, lalu **Stop → Start All**.
   (Kalau Document Root dipakai web lain, tanya Claude cara pakai port lain.)
6. Izinkan firewall: saat muncul jendela Windows Firewall untuk Apache, centang **Private networks** → **Allow**.
   Kalau tidak muncul: Windows Security → Firewall → *Allow an app* → centang Apache (httpd) di kolom **Private**.

## Di HP
Sambung ke WiFi kantor → buka Chrome → ketik `http://192.168.10.5` (IP PC tadi).

Tips: agar IP PC tidak berubah-ubah, minta setting **IP static / DHCP reservation** di router/MikroTik untuk PC itu.
Akses dari luar kantor: pakai VPN kantor (jangan port-forward).
