# Online-kan Demo Smile IT Center (gratis, Render)

Hasil akhir: link seperti `https://smile-it-center-demo.onrender.com` yang bisa dibuka di HP & PC.
Isinya **data contoh**, bukan data kantor. Waktu: ±20 menit, sekali saja.

> Catatan Render gratis: kalau 15 menit tidak ada yang buka, server "tidur".
> Pembukaan pertama sesudahnya butuh ±1 menit, dan data contoh kembali seperti awal. Untuk demo itu normal.

## Langkah 1 — Taruh kode di GitHub (pakai GitHub Desktop, tanpa ketik perintah)
1. Buat akun di https://github.com (kalau belum punya).
2. Install **GitHub Desktop**: https://desktop.github.com → login dengan akun GitHub.
3. Di GitHub Desktop: **File → Add local repository** → pilih `C:\laragon\www\smile-it-center`.
   - Muncul tulisan "this directory does not appear to be a Git repository" → klik **create a repository** → klik **Create repository**.
4. Klik **Publish repository** (kanan atas).
   - Nama: `smile-it-center`
   - **Centang "Keep this code private"** (biar kode kantor tidak publik)
   - Klik **Publish repository**.

File rahasia `.env` dan folder `vendor` otomatis TIDAK ikut (sudah diatur di `.gitignore`). Aman.

## Langkah 2 — Deploy di Render
1. Buka https://render.com → **Get Started** → daftar pakai **GitHub** (paling gampang).
2. Klik **New +** → **Blueprint**.
3. Pilih repo `smile-it-center` (kalau tidak muncul: klik **Configure account** → izinkan repo itu).
4. Render membaca file `render.yaml` otomatis. Klik **Apply** / **Deploy Blueprint**.
5. Tunggu ±5–10 menit sampai status **Live** (hijau).
6. Klik link `...onrender.com` di atas halaman. Selesai!

## Login demo
Di halaman login ada kotak **Mode Demo** — klik tombol Admin / Staff IT / Management, lalu **Masuk**.
Password semua akun demo: `demo12345`

## Kalau kamu ubah tampilan/kode nanti
Buka GitHub Desktop → tulis ringkasan di kolom kiri bawah → **Commit to main** → **Push origin**.
Render otomatis deploy ulang dalam beberapa menit.

## Kalau gagal
- Render → service kamu → tab **Logs**: salin 20 baris terakhir, kirim ke Claude.
- Halaman tanpa warna/berantakan: tunggu deploy selesai lalu refresh (Ctrl+F5).
