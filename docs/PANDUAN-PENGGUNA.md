# Panduan Singkat Pengguna — Smile IT Center

## Login pertama
1. Buka alamat aplikasi (mis. `http://192.168.10.5`) dari jaringan kantor/VPN.
2. Masuk dengan email & password dari Administrator IT. Akun baru wajib mengganti password saat login pertama.

## Rutinitas harian IT Support
1. **Dashboard** – kalimat paling atas menyebutkan apa yang perlu dikerjakan dulu. Klik nama lokasi untuk memfilter (klik lagi untuk kembali ke semua lokasi). Satu kotak kecil = satu perangkat; klik kotaknya untuk melihat ringkasan tanpa pindah halaman.
2. **Permasalahan** – setiap laporan gangguan: *Catat Permasalahan* → isi gejala → tambahkan *catatan penanganan* selama proses → isi *Penyebab* & *Solusi* → status *Selesai*. Gunakan pencarian untuk menemukan solusi kasus lama.
3. **Aktivitas Harian** – catat semua pekerjaan sebelum pulang. Status *Berlanjut* wajib diisi tindak lanjut.

## Tiket dari karyawan
**Untuk karyawan (tanpa login):**
1. **Cara tercepat:** scan stiker QR di PC/monitor/printer yang bermasalah dengan kamera HP (HP harus tersambung WiFi kantor). Form lapor terbuka dengan perangkat & lokasi sudah terisi.
   Tanpa stiker: buka `http://<alamat-server>/lapor` (link juga ada di halaman login: *Lapor Masalah IT*) dan pilih lokasi.
2. Isi **nama** dan **No. HP/WhatsApp** (wajib — IT akan menghubungi nomor ini), jenis masalah, urgensi, dan penjelasan kendala. Divisi dan judul boleh dikosongkan. Nama & nomor HP diingat di HP Anda untuk laporan berikutnya. Lampirkan foto/screenshot bila ada (maks. 3 file; foto besar otomatis dikecilkan).
3. Setelah terkirim, muncul **Nomor tiket** dan **PIN 6 angka**. Catat/foto keduanya — PIN hanya ditampilkan sekali.
4. Untuk cek status kapan saja: buka `/lapor`, isi nomor tiket + PIN di kotak *Cek status tiket*. Pelapor bisa menambahkan info/balasan; bila tiket sudah *Selesai* lalu dibalas, tiket otomatis dibuka kembali.

**Untuk IT Support:**
- Tiket dari scan QR otomatis tertaut ke perangkatnya (muncul di *Riwayat Permasalahan* perangkat). Di detail tiket ada tombol telepon dan *WhatsApp* ke pelapor.
- Tiket baru muncul sebagai angka merah di menu *Permasalahan & Solusi*, tab *Tiket Karyawan*, dan di Dashboard.
- Tangani seperti permasalahan biasa: tetapkan PIC, ubah status, isi penyebab & solusi.
- Saat menambah catatan penanganan, centang **Tampilkan ke pelapor** agar karyawan bisa membacanya. Tanpa centang = catatan internal IT (tidak terlihat pelapor). Solusi akhir ikut tampil ke pelapor.
- Status *Selesai*/*Ditutup* wajib mengisi Solusi.

## Inventaris
- *Tambah Perangkat*: kode aset dibuat otomatis bila dikosongkan. Unggah foto & nota.
- **Label QR:** *Inventaris → Cetak Label QR* (bisa difilter per lokasi/kategori/status, ukuran kecil/sedang/besar), atau tombol *Cetak Label* di halaman perangkat. Cetak di kertas stiker A4 dengan skala 100%, gunting di garis putus-putus, tempel di sisi depan/samping perangkat yang mudah di-scan. Setiap perangkat punya kode QR acak sendiri; label tetap berlaku walau perangkat dipindah lokasi (lokasi tiket mengikuti data inventaris terbaru).
- Sebelum mencetak label massal, pastikan alamat server sudah final (lihat peringatan merah di halaman cetak bila alamat belum bisa dibuka dari HP).
- Saat perangkat dipindah/ganti pengguna/rusak, cukup edit datanya – riwayat tercatat otomatis.
- Dari halaman perangkat bisa langsung *Catat Masalah* atau *Maintenance*.

## Password Vault
- Klik ikon mata/salin → masukkan **password akun Anda** → vault terbuka 5 menit.
- Password tampil maksimal 30 detik; clipboard dibersihkan 30 detik setelah disalin.
- Jangan menulis password di kolom *Keterangan* atau modul lain.
- Entri level *Hanya Administrator IT* tidak terlihat oleh Staff.

## Dokumentasi Jaringan
- Catat setiap IP static/reserved per lokasi. Sistem menolak IP ganda di lokasi yang sama.
- Simpan file backup MikroTik (`.rsc` / `.backup`) di *Topologi, Konfigurasi & Backup* jenis *Backup Konfigurasi*.

## Maintenance
- Jadwalkan dengan checklist bawaan (bisa diubah). Saat selesai, isi tindakan, biaya, kondisi akhir, dan jadwal berikutnya – jadwal berikutnya dibuat otomatis.

## Knowledge Base
- Tulis SOP/panduan dengan editor; gambar/screenshot bisa di-paste atau drag & drop.
- Setiap perubahan isi menyimpan versi baru; versi lama bisa dilihat & dipulihkan.
- Artikel *Handbook IT Support & Panduan Serah Terima* sudah tersedia sebagai titik awal.

## Laporan
- Menu *Laporan* → pilih periode/lokasi/petugas → *Export PDF* (untuk management/HR) atau *Export Excel* (data detail per sheet).

## Administrator IT
- *Pengguna & Hak Akses*: tambah akun, atur role, nonaktifkan akun yang keluar.
- *Audit Log*: lihat siapa mengubah apa (nilai sebelum/sesudah).
- *Sampah*: pulihkan data yang terhapus.
- *Password Vault → Log Akses*: siapa melihat/menyalin password.
