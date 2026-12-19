# Panduan Singkat Pengguna — Smile IT Center

## Login pertama
1. Buka alamat aplikasi (mis. `http://192.168.10.5`) dari jaringan kantor/VPN.
2. Masuk dengan email & password dari Administrator IT. Akun baru wajib mengganti password saat login pertama.

## Rutinitas harian IT Support
1. **Dashboard** – cek masalah aktif, maintenance jatuh tempo/terlambat. Klik tombol lokasi untuk memfilter.
2. **Permasalahan** – setiap laporan gangguan: *Catat Permasalahan* → isi gejala → tambahkan *catatan penanganan* selama proses → isi *Penyebab* & *Solusi* → status *Selesai*. Gunakan pencarian untuk menemukan solusi kasus lama.
3. **Aktivitas Harian** – catat semua pekerjaan sebelum pulang. Status *Berlanjut* wajib diisi tindak lanjut.

## Tiket dari karyawan
**Untuk karyawan (tanpa login):**
1. Buka `http://<alamat-server>/lapor` (link juga ada di halaman login: *Lapor Masalah IT*).
2. Isi nama, divisi, kontak, lokasi, jenis masalah, urgensi, judul dan penjelasan. Lampirkan foto/screenshot bila ada (maks. 3 file; foto besar otomatis dikecilkan).
3. Setelah terkirim, muncul **Nomor tiket** dan **PIN 6 angka**. Catat/foto keduanya — PIN hanya ditampilkan sekali.
4. Untuk cek status kapan saja: buka `/lapor`, isi nomor tiket + PIN di kotak *Cek status tiket*. Pelapor bisa menambahkan info/balasan; bila tiket sudah *Selesai* lalu dibalas, tiket otomatis dibuka kembali.

**Untuk IT Support:**
- Tiket baru muncul sebagai angka merah di menu *Permasalahan & Solusi*, tab *Tiket Karyawan*, dan di Dashboard.
- Tangani seperti permasalahan biasa: tetapkan PIC, ubah status, isi penyebab & solusi.
- Saat menambah catatan penanganan, centang **Tampilkan ke pelapor** agar karyawan bisa membacanya. Tanpa centang = catatan internal IT (tidak terlihat pelapor). Solusi akhir ikut tampil ke pelapor.
- Status *Selesai*/*Ditutup* wajib mengisi Solusi.

## Inventaris
- *Tambah Perangkat*: kode aset dibuat otomatis bila dikosongkan. Unggah foto & nota.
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
