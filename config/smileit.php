<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Smile IT Center
|--------------------------------------------------------------------------
| Daftar pilihan (opsi) yang dipakai di formulir, filter dan laporan.
| Kunci (key) disimpan di database, label ditampilkan di antarmuka.
*/

return [

    'company' => 'CV Smile Island Digital Printing',

    // Mode demo online (portofolio): data contoh, akun demo ditampilkan di halaman login,
    // akun demo tidak bisa diubah password/emailnya. JANGAN aktifkan untuk data asli.
    'demo' => (bool) env('DEMO_MODE', false),

    'vault' => [
        'key' => env('VAULT_KEY'),
        'unlock_minutes' => (int) env('VAULT_UNLOCK_MINUTES', 5),
    ],

    // Akun admin pertama (dibaca lewat config agar tetap berfungsi setelah config:cache)
    'admin_email' => env('ADMIN_EMAIL', 'admin@smileit.local'),
    'admin_password' => env('ADMIN_PASSWORD'),

    // Alamat server yang ditanam di QR code label perangkat. Harus bisa dibuka dari HP karyawan,
    // mis. https://smileit.my.id atau http://192.168.10.5 (jangan localhost / .test). Kosong = memakai APP_URL.
    'qr_base_url' => env('QR_BASE_URL'),

    // Lokasi folder backup & program mysqldump (Laragon: C:\laragon\bin\mysql\mysql-8.x\bin\mysqldump.exe)
    'backup_path' => env('BACKUP_PATH', storage_path('backups')),
    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'backup_keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),

    'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('ALLOWED_IPS', ''))))),

    'upload' => [
        'max_kb' => 20480, // 20 MB per file
        'mimes' => 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,rar,7z,rsc,backup,conf,cfg,log,json,xml,vsdx,drawio',
    ],

    'roles' => [
        'admin' => 'Administrator IT',
        'staff' => 'Staff IT',
        'management' => 'Management',
    ],

    'location_types' => [
        'kantor_utama' => 'Kantor Utama',
        'subcabang' => 'Subcabang',
    ],

    'device_conditions' => [
        'baik' => 'Baik',
        'perlu_perhatian' => 'Perlu Perhatian',
        'rusak' => 'Rusak',
        'dalam_perbaikan' => 'Dalam Perbaikan',
    ],

    'device_statuses' => [
        'aktif' => 'Aktif Digunakan',
        'cadangan' => 'Cadangan / Stok',
        'dipinjam' => 'Dipinjam',
        'nonaktif' => 'Nonaktif / Afkir',
    ],

    'device_history_types' => [
        'pembelian' => 'Pembelian / Registrasi',
        'mutasi' => 'Mutasi Lokasi / Pengguna',
        'perbaikan' => 'Perbaikan',
        'upgrade' => 'Upgrade',
        'maintenance' => 'Maintenance',
        'kondisi' => 'Perubahan Kondisi',
        'lainnya' => 'Lainnya',
    ],

    'issue_priorities' => [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
        'kritis' => 'Kritis',
    ],

    'issue_statuses' => [
        'open' => 'Baru',
        'in_progress' => 'Dikerjakan',
        'pending' => 'Menunggu (Vendor/Part)',
        'resolved' => 'Selesai',
        'closed' => 'Ditutup',
    ],

    'issue_categories' => [
        'hardware' => 'Hardware',
        'software' => 'Software / Aplikasi',
        'jaringan' => 'Jaringan / Internet',
        'printer' => 'Printer / Mesin Cetak',
        'cctv' => 'CCTV',
        'akun' => 'Akun / Akses',
        'server' => 'Server',
        'lainnya' => 'Lainnya',
    ],

    'ip_types' => [
        'static' => 'Static',
        'dhcp_reserved' => 'DHCP Reserved',
        'dhcp' => 'DHCP Dinamis',
        'public' => 'IP Publik',
    ],

    'link_types' => [
        'vpn' => 'VPN',
        'isp' => 'Internet / ISP',
        'p2p' => 'Point-to-Point / Wireless',
        'lan' => 'LAN / Fiber Internal',
    ],

    'link_statuses' => [
        'aktif' => 'Aktif',
        'cadangan' => 'Cadangan / Failover',
        'gangguan' => 'Gangguan',
        'nonaktif' => 'Nonaktif',
    ],

    'network_doc_types' => [
        'topologi' => 'Topologi Jaringan',
        'konfigurasi' => 'Dokumentasi Konfigurasi',
        'backup' => 'Backup Konfigurasi Perangkat',
    ],

    'vault_categories' => [
        'server' => 'Server',
        'mikrotik' => 'MikroTik / Router',
        'cctv' => 'CCTV / NVR',
        'wifi' => 'WiFi',
        'aplikasi' => 'Aplikasi',
        'email' => 'Email / Akun Cloud',
        'perangkat' => 'Perangkat Lain',
        'lainnya' => 'Lainnya',
    ],

    'vault_access_levels' => [
        'staff' => 'Admin & Staff IT',
        'admin' => 'Hanya Administrator IT',
    ],

    'maintenance_types' => [
        'preventif' => 'Preventif (Terjadwal)',
        'korektif' => 'Korektif (Perbaikan)',
        'inspeksi' => 'Inspeksi / Pengecekan',
    ],

    'maintenance_statuses' => [
        'dijadwalkan' => 'Dijadwalkan',
        'selesai' => 'Selesai',
        'ditunda' => 'Ditunda',
        'dibatalkan' => 'Dibatalkan',
    ],

    'activity_categories' => [
        'troubleshooting' => 'Troubleshooting',
        'maintenance' => 'Maintenance',
        'instalasi' => 'Instalasi / Setup',
        'konfigurasi' => 'Konfigurasi Jaringan / Server',
        'support' => 'Support Pengguna',
        'backup' => 'Backup',
        'administrasi' => 'Administrasi / Dokumentasi',
        'pengadaan' => 'Pengadaan',
        'lainnya' => 'Lainnya',
    ],

    'activity_statuses' => [
        'selesai' => 'Selesai',
        'berlanjut' => 'Berlanjut / Follow Up',
    ],

    'kb_statuses' => [
        'draft' => 'Draft',
        'published' => 'Terbit',
    ],
];
