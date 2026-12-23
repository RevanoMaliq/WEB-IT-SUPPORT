# Smile IT Center

Aplikasi web internal IT Support **CV Smile Island Digital Printing** untuk 2 kantor utama (Ngagel, Rungkut) dan 2 subcabang (MSI, SMK).
Memusatkan administrasi IT, inventaris perangkat, dokumentasi jaringan, password vault, riwayat permasalahan & solusi, maintenance, knowledge base, serta laporan kerja.

**Stack:** Laravel 13 · PHP 8.3 · MySQL/MariaDB · Blade · Tailwind CSS 4 · Alpine.js · Trix editor · DomPDF · FastExcel

## Modul

| Menu | Isi |
|---|---|
| Dashboard | Ringkasan perangkat, masalah aktif, maintenance jatuh tempo/terlambat, aktivitas terbaru, filter per lokasi |
| Inventaris IT | Komputer, server, printer, CCTV, MikroTik, switch, CPE, dll. Spesifikasi, lokasi, pengguna, kondisi, foto, lampiran, riwayat otomatis (mutasi/kondisi) |
| Permasalahan & Solusi | Tanggal, lokasi, perangkat, gejala, penyebab, troubleshooting, solusi, dokumentasi, status, timeline penanganan, saran solusi kasus serupa |
| Dokumentasi Jaringan | IP address (subnet, gateway, VLAN, MAC), koneksi ISP/VPN antar kantor, topologi, dokumentasi konfigurasi, backup konfigurasi |
| Password Vault | Kredensial terenkripsi AES-256-GCM (kunci terpisah `VAULT_KEY`), autentikasi ulang sebelum lihat, auto-lock, masking, salin + auto-clear clipboard, log akses |
| Maintenance | Jadwal & riwayat, checklist, tindakan, kondisi akhir, biaya, jadwal berikutnya dibuat otomatis |
| Knowledge Base | SOP & panduan, rich text + gambar/screenshot, lampiran, kategori, tag, versi dokumen + pulihkan versi, cetak/PDF, handbook serah terima bawaan |
| Aktivitas & Laporan | Catatan kerja harian, tindak lanjut, rekap periode, export **PDF** dan **Excel** |
| Tiket Karyawan | Form publik `/lapor` (tanpa login) untuk karyawan melapor masalah IT, nomor tiket + PIN untuk cek status, balasan dua arah, catatan internal IT tidak terlihat pelapor. **Label QR per perangkat**: karyawan scan stiker di PC/monitor/printer → form lapor dengan perangkat & lokasi terisi, cukup isi nama, no. HP, dan kendala |
| Pengaturan | Master lokasi, kategori perangkat, kategori KB, pengguna & hak akses, audit log, sampah (pulihkan data terhapus) |

## Hak akses

| | Administrator IT | Staff IT | Management |
|---|:-:|:-:|:-:|
| Lihat dashboard, inventaris, masalah, jaringan, maintenance, KB, laporan | ✔ | ✔ | ✔ (read-only) |
| Tambah/ubah/hapus data operasional | ✔ | ✔ | ✖ |
| Password Vault | ✔ semua entri | ✔ entri level *Staff* | ✖ |
| Dokumen konfigurasi & backup, endpoint VPN | ✔ | ✔ | ✖ disembunyikan |
| Draft artikel KB | ✔ | ✔ | ✖ |
| Master lokasi & kategori perangkat | ✔ | lihat | ✖ |
| Pengguna, audit log, sampah, log akses vault | ✔ | ✖ | ✖ |

## Keamanan
- Login dengan rate limit (5×/menit), sesi terenkripsi, akun nonaktif otomatis keluar, wajib ganti password awal.
- Pembatasan IP opsional (`ALLOWED_IPS`) + contoh pembatasan di Nginx — hanya LAN kantor/VPN.
- Password vault **tidak pernah** disimpan plaintext, tidak masuk audit log, log aplikasi, session flash, maupun laporan/export.
- Semua perubahan data tercatat di audit log (sebelum/sesudah), termasuk login, akses vault, export.
- Soft delete di semua modul; Administrator dapat memulihkan dari menu Sampah.
- Lampiran disimpan di disk privat dan hanya bisa diunduh lewat aplikasi setelah login.
- Isi rich text disanitasi (HTMLPurifier) untuk mencegah XSS.

## Perintah perawatan
```bash
php artisan smileit:check    # cek kesiapan server: PHP, ekstensi, DB, migrasi, APP_KEY, VAULT_KEY, izin folder, batas upload
php artisan smileit:backup   # backup database + lampiran + .env ke satu ZIP (BACKUP_PATH), hapus backup > BACKUP_KEEP_DAYS hari
```

## Dokumentasi
- [docs/INSTALASI-DEPLOYMENT.md](docs/INSTALASI-DEPLOYMENT.md) — instalasi server kantor 24/7 (Ubuntu + Nginx, atau Windows + Laragon), backup, update.
- [docs/ANALISIS-KEBUTUHAN.md](docs/ANALISIS-KEBUTUHAN.md) — analisis kebutuhan, arsitektur, dan struktur data.
- [docs/PANDUAN-PENGGUNA.md](docs/PANDUAN-PENGGUNA.md) — panduan singkat pemakaian harian.
- [docs/UPGRADE-v1.2-LARAGON.md](docs/UPGRADE-v1.2-LARAGON.md) — langkah upgrade dari v1.0/v1.1 ke v1.2 di Laragon.
- [docs/UPGRADE-v1.1-LARAGON.md](docs/UPGRADE-v1.1-LARAGON.md) — langkah upgrade dari v1.0 ke v1.1 di Laragon.

## Pengembangan lokal (ringkas)
```bash
composer install
cp .env.example .env && php artisan key:generate && php artisan vault:key
# atur DB_* di .env, lalu:
php artisan migrate --seed
php artisan storage:link   # opsional
npm install && npm run build   # aset sudah ter-build di public/build
php artisan serve
```

## Pengujian
```bash
# buat database kosong smile_it_test untuk pengujian (lihat phpunit.xml)
php artisan test
```
Terdapat 43 tes fungsional (autentikasi, hak akses tiap role, CRUD semua modul, enkripsi & re-auth vault, audit, soft delete/restore, export PDF/Excel, render semua halaman untuk 3 role).
