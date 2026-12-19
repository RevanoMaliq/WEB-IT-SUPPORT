<?php

namespace Database\Seeders;

use App\Models\KbArticle;
use App\Models\KbCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Artikel panduan awal (handbook) — dapat diedit/ditambah langsung dari aplikasi. */
class KnowledgeBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as [$cat, $title, $summary, $tags, $body, $pinned]) {
            if (KbArticle::withTrashed()->where('slug', Str::slug($title))->exists()) {
                continue;
            }
            $article = KbArticle::create([
                'category_id' => KbCategory::where('slug', $cat)->value('id'),
                'title' => $title, 'summary' => $summary, 'tags' => $tags, 'body' => $body,
                'status' => 'published', 'version' => 1, 'is_pinned' => $pinned,
            ]);
            $article->versions()->create(['version' => 1, 'title' => $title, 'summary' => $summary, 'body' => $body, 'change_note' => 'Versi awal (bawaan sistem)']);
        }
    }

    private function articles(): array
    {
        return [
            ['serah-terima', 'Handbook IT Support & Panduan Serah Terima', 'Panduan utama untuk IT Support baru: tanggung jawab, rutinitas, dan cara memakai Smile IT Center.', 'handbook, onboarding, serah terima', <<<'HTML'
<h2>1. Ruang lingkup</h2>
<div>IT Support CV Smile Island Digital Printing menangani <strong>2 kantor utama (Ngagel &amp; Rungkut)</strong> dan <strong>2 subcabang (MSI &amp; SMK)</strong>: komputer, printer/mesin cetak, server, CCTV, jaringan (MikroTik, switch, CPE), VPN antar kantor, serta akun aplikasi.</div>
<h2>2. Cara memakai Smile IT Center</h2>
<ul>
<li><strong>Inventaris IT</strong> — setiap perangkat baru wajib didaftarkan (kode aset, lokasi, pengguna, spesifikasi, foto).</li>
<li><strong>Permasalahan &amp; Solusi</strong> — setiap laporan gangguan dicatat, termasuk penyebab, langkah troubleshooting, dan solusi. Sebelum menangani masalah, cari dulu solusi sebelumnya.</li>
<li><strong>Dokumentasi Jaringan</strong> — IP address, koneksi VPN/ISP, topologi, dan file backup konfigurasi.</li>
<li><strong>Password Vault</strong> — satu-satunya tempat menyimpan password perangkat/akun. Jangan simpan password di Notepad, chat, atau kertas.</li>
<li><strong>Maintenance</strong> — jadwal dan hasil pemeliharaan rutin.</li>
<li><strong>Aktivitas</strong> — catat pekerjaan harian setiap hari sebelum pulang.</li>
</ul>
<h2>3. Rutinitas</h2>
<ul>
<li><strong>Harian:</strong> cek dashboard (masalah aktif &amp; maintenance jatuh tempo), cek koneksi internet &amp; VPN semua kantor, cek CCTV merekam, catat aktivitas.</li>
<li><strong>Mingguan:</strong> backup konfigurasi MikroTik, cek kapasitas storage server/NVR, cek update antivirus.</li>
<li><strong>Bulanan:</strong> laporan aktivitas ke management (menu Laporan → Export PDF/Excel), review inventaris, ganti password penting sesuai kebijakan.</li>
</ul>
<h2>4. Checklist serah terima</h2>
<ul>
<li>Akun Smile IT Center untuk IT Support baru sudah dibuat dengan role yang sesuai.</li>
<li>Seluruh password di vault sudah diperbarui setelah pergantian personel.</li>
<li>Masalah aktif dan tindak lanjut terbuka sudah dijelaskan/dialihkan PIC-nya.</li>
<li>Kontak vendor/ISP dan lokasi perangkat penting sudah dikenalkan.</li>
</ul>
HTML, true],
            ['sop', 'SOP Penanganan Permasalahan IT', 'Alur standar dari laporan masuk sampai masalah selesai dan terdokumentasi.', 'sop, troubleshooting, helpdesk', <<<'HTML'
<h2>Alur</h2>
<ol>
<li><strong>Terima laporan</strong> — catat nama pelapor, lokasi, perangkat, dan gejala.</li>
<li><strong>Catat di menu Permasalahan</strong> — tentukan kategori dan prioritas (Kritis: produksi/cetak berhenti; Tinggi: satu divisi terganggu; Sedang: satu pengguna; Rendah: permintaan non-mendesak).</li>
<li><strong>Cari solusi sebelumnya</strong> — gunakan pencarian di menu Permasalahan dan Knowledge Base.</li>
<li><strong>Diagnosa &amp; troubleshooting</strong> — tulis setiap langkah yang dicoba di kolom Troubleshooting / catatan penanganan.</li>
<li><strong>Solusi</strong> — tulis penyebab dan solusi dengan jelas agar bisa dipakai ulang. Lampirkan foto/screenshot.</li>
<li><strong>Konfirmasi ke pengguna</strong>, lalu ubah status menjadi <em>Selesai</em>.</li>
<li>Jika masalah berulang, buat artikel Knowledge Base.</li>
</ol>
<h2>Eskalasi</h2>
<div>Masalah kritis yang tidak selesai dalam 2 jam dilaporkan ke atasan/management. Masalah ISP dilaporkan ke provider beserta nomor tiket yang dicatat di catatan penanganan.</div>
HTML, true],
            ['jaringan', 'Backup Konfigurasi MikroTik', 'Cara membuat backup .rsc dan .backup MikroTik lalu menyimpannya di Dokumentasi Jaringan.', 'mikrotik, backup, konfigurasi', <<<'HTML'
<h2>Kapan dilakukan</h2>
<div>Setiap minggu dan <strong>setiap sebelum/sesudah mengubah konfigurasi</strong>.</div>
<h2>Langkah (Terminal Winbox)</h2>
<pre>/export show-sensitive file=NAMA-ROUTER-YYYYMMDD
/system backup save name=NAMA-ROUTER-YYYYMMDD</pre>
<ol>
<li>Buka menu <strong>Files</strong> di Winbox, download file <code>.rsc</code> dan <code>.backup</code>.</li>
<li>Di Smile IT Center buka <strong>Dokumentasi Jaringan → Dokumen → Tambah</strong>, jenis <em>Backup Konfigurasi Perangkat</em>, pilih perangkat MikroTik, unggah kedua file.</li>
<li>Isi versi/tanggal dan ringkasan perubahan.</li>
<li>Hapus file backup dari router bila storage router kecil.</li>
</ol>
<div><strong>Catatan:</strong> file <code>.rsc</code> dengan <em>show-sensitive</em> berisi password — hanya Admin/Staff IT yang dapat melihat dokumen jenis backup.</div>
HTML, false],
            ['troubleshooting', 'Checklist Troubleshooting Internet / Jaringan Lambat', 'Langkah cepat memeriksa gangguan koneksi internet atau jaringan lokal.', 'internet, jaringan, lambat, troubleshooting', <<<'HTML'
<ol>
<li>Pastikan masalah di satu PC atau seluruh kantor.</li>
<li>Satu PC: cek kabel/WiFi, IP (<code>ipconfig</code>), ping gateway, ping 8.8.8.8, ping nama domain (cek DNS).</li>
<li>Seluruh kantor: cek modem/ONT ISP (lampu LOS/PON), cek interface WAN di MikroTik, cek <em>Torch</em> untuk pemakaian bandwidth berlebih.</li>
<li>Cek status VPN antar kantor di menu Dokumentasi Jaringan → Koneksi.</li>
<li>Jika ISP down, hubungi provider dan catat nomor tiket di Permasalahan.</li>
<li>Pindahkan ke link cadangan (failover) bila tersedia.</li>
</ol>
HTML, false],
            ['cctv', 'Pengecekan Rutin CCTV & NVR', 'Checklist mingguan untuk memastikan kamera dan rekaman berjalan normal.', 'cctv, nvr, rekaman', <<<'HTML'
<ul>
<li>Semua kamera tampil di NVR dan tidak ada kamera <em>offline</em>.</li>
<li>Rekaman bisa diputar ulang minimal 7 hari ke belakang.</li>
<li>Status HDD NVR <em>Normal</em> dan tanggal/jam NVR sesuai.</li>
<li>Lensa kamera bersih, posisi tidak berubah.</li>
<li>Akses remote (aplikasi/VPN) berfungsi.</li>
</ul>
<div>Catat hasil di menu <strong>Maintenance</strong>. Password NVR disimpan di Password Vault kategori CCTV.</div>
HTML, false],
            ['software', 'SOP Instalasi PC / Laptop Baru', 'Standar setup perangkat baru sebelum diserahkan ke pengguna.', 'instalasi, pc, laptop, setup', <<<'HTML'
<ol>
<li>Daftarkan perangkat di <strong>Inventaris</strong> (kode aset otomatis, foto, nomor seri).</li>
<li>Install OS berlisensi, driver, dan update Windows.</li>
<li>Install software standar: browser, office, PDF reader, antivirus, aplikasi remote support, aplikasi desain/cetak sesuai divisi.</li>
<li>Set nama komputer sesuai kode aset, join ke jaringan, set IP (bila static catat di Dokumentasi Jaringan → IP).</li>
<li>Pasang printer/sharing yang dibutuhkan.</li>
<li>Buat akun pengguna, aktifkan lock screen.</li>
<li>Serahkan ke pengguna dan isi kolom Pengguna di Inventaris.</li>
</ol>
HTML, false],
            ['backup', 'Backup Database & File Smile IT Center', 'Prosedur backup aplikasi Smile IT Center beserta kunci vault.', 'backup, server, aplikasi', <<<'HTML'
<h2>Yang wajib dibackup</h2>
<ul>
<li>Database MySQL <code>smile_it_center</code> (dump harian otomatis — lihat panduan deployment).</li>
<li>Folder <code>storage/app/private</code> (lampiran, foto, gambar KB).</li>
<li>File <code>.env</code>, terutama <strong>APP_KEY</strong> dan <strong>VAULT_KEY</strong>. Tanpa VAULT_KEY isi Password Vault tidak bisa dibuka.</li>
</ul>
<h2>Penyimpanan</h2>
<div>Simpan backup di lokasi berbeda dari server (NAS kantor lain / media eksternal terenkripsi). Simpan salinan VAULT_KEY secara offline di tempat aman yang hanya diketahui Administrator IT dan pimpinan.</div>
<h2>Uji restore</h2>
<div>Lakukan uji restore minimal 3 bulan sekali.</div>
HTML, false],
        ];
    }
}
