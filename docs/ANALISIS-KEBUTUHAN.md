# Analisis Kebutuhan & Rancangan — Smile IT Center

## 1. Konteks
- Pengguna: IT Support CV Smile Island Digital Printing (Administrator IT, Staff IT) dan Management (pemantau, read-only).
- Cakupan lokasi: Kantor Ngagel, Kantor Rungkut (kantor utama), Subcabang MSI dan SMK. Lokasi bisa ditambah dari menu Master Data.
- Deployment: server lokal kantor 24/7, diakses melalui LAN atau VPN resmi. Tidak bergantung internet (tanpa CDN/font eksternal).
- Prioritas: MVP ringan, stabil, aman, langsung dipakai; mudah dikembangkan.

## 2. Kebutuhan fungsional → implementasi
| Kebutuhan | Implementasi |
|---|---|
| Ringkasan kondisi & filter lokasi | `DashboardController` – statistik, kondisi perangkat, masalah aktif, jadwal maintenance (14/30 hari & terlambat), aktivitas terbaru, ringkasan per lokasi |
| Inventaris + riwayat | `devices`, `device_histories`; kode aset otomatis `LOKASI-KATEGORI-001`; riwayat otomatis saat pindah lokasi/pengguna/kondisi/status & saat maintenance selesai |
| Permasalahan & solusi | `issues`, `issue_updates`; kode `ISS-YYMM-0001`; solusi wajib saat Selesai/Ditutup; pencarian di gejala/penyebab/troubleshooting/solusi; saran kasus serupa |
| Dokumentasi jaringan | `ip_addresses` (unik per lokasi), `network_links` (ISP/VPN/P2P), `network_documents` (topologi/konfigurasi/backup + file) |
| Password vault | `vault_entries` (kolom `secret`, `secret_notes` terenkripsi), `vault_access_logs`; re-auth per sesi (5 menit), level akses admin/staff |
| Maintenance | `maintenances` dengan checklist JSON, biaya, kondisi akhir, jadwal berikutnya otomatis |
| Knowledge base | `kb_categories`, `kb_articles`, `kb_article_versions`; editor Trix + upload gambar; versi & pulihkan; cetak |
| Aktivitas & laporan | `activities`; `ReportService` → tampilan, PDF (DomPDF), Excel multi-sheet (FastExcel) |
| Pengaturan | Master lokasi/kategori, pengguna & role, audit log, sampah |
| Semua modul | CRUD, pencarian, filter, upload (`attachments` polimorfik), soft delete, validasi, audit (`audit_logs`) |

## 3. Kebutuhan non-fungsional
- **Keamanan:** lihat README bagian Keamanan. Enkripsi vault memakai `VAULT_KEY` terpisah dari `APP_KEY`.
- **Ringan:** tanpa queue/worker/Redis wajib; cache, sesi di database; aset statis sudah di-build.
- **Stabil:** MySQL/MariaDB, foreign key, transaksi untuk versi KB, soft delete.
- **Responsif:** layout sidebar desktop; di HP menu geser, tabel berubah menjadi kartu/kolom ringkas.

## 4. Arsitektur kode (modular)
```
app/
  Http/Controllers/        satu controller per modul (Network/, Settings/, Auth/)
  Http/Middleware/         RestrictIp, SecurityHeaders, EnsureAccountUsable
  Models/                  model Eloquent + scope pencarian/visibilitas
  Services/                AuditLogger, VaultCipher, AttachmentService, ReportService
  Traits/                  Auditable (audit otomatis), HasAttachments, TracksUser
  Support/helpers.php      helper tampilan (badge, rupiah, tanggal)
config/smileit.php         semua daftar pilihan (status, kategori, role) – ubah di sini
resources/views/           Blade per modul + components/ (form, tabel, badge, lampiran)
database/migrations        skema per domain; seeders: master data, admin, handbook KB
tests/Feature              pengujian fungsional
```
Menambah modul baru: buat migration + model (pakai trait `Auditable`, `SoftDeletes`, `HasAttachments` bila perlu) + controller + view, daftarkan route & menu di `layouts/app.blade.php`.

## 5. Di luar cakupan MVP (bisa ditambah nanti)
Notifikasi email/Telegram jadwal maintenance, QR code label aset, monitoring otomatis (ping/SNMP), integrasi password manager eksternal, 2FA, tiket dari pengguna non-IT.
