# Deploy pembaruan UI (branch `ui-accessibility-pass`) — Laragon, Windows

Hanya mengubah tampilan (`resources/views`) dan CSS. **Tidak ada** perubahan database, `.env`, `vendor`, atau konfigurasi.

**Jangan** jalankan `migrate`, `db:seed`, `composer`, `npm`, atau *Stop/Start All* Laragon untuk pembaruan ini. Tidak satu pun diperlukan, dan server juga menjalankan aplikasi lain.

Siapkan dari laptop: `build-ui.zip` (isi `public/build`, karena folder itu tidak ikut di Git).
Kerjakan di luar jam sibuk. Berhenti di langkah mana pun yang hasilnya tidak sesuai.

## 1. Periksa (hanya membaca)
```bat
cd /d C:\laragon\www\smile-it-center
git status
git log -1 --oneline
```
Harus: branch `main`, *working tree clean*, commit `84ae3c2`. Bila berbeda, **berhenti**.

## 2. Ambil branch (belum mengubah aplikasi)
```bat
git fetch origin ui-accessibility-pass:ui-accessibility-pass
```
Bila GitHub tidak bisa diakses, salin `ui-accessibility-pass.bundle` dari laptop ke `C:\backup-smileit`, lalu:
```bat
git fetch C:\backup-smileit\ui-accessibility-pass.bundle ui-accessibility-pass:ui-accessibility-pass
```
Periksa isinya; hanya boleh ada `resources/views/...` dan `docs/...`:
```bat
git diff --name-only main ui-accessibility-pass
```

## 3. Backup aset lama
```bat
xcopy public\build C:\backup-smileit\build-sebelum-ui /E /I
```

## 4. Pasang (mulai berdampak ke pengguna)
Ekstrak `build-ui.zip` ke `public\build` (pilih *Replace*), sehingga `public\build\manifest.json` tertimpa. Lalu:
```bat
git checkout ui-accessibility-pass
php artisan view:clear
```

## 5. Periksa hasil
Muat ulang dengan Ctrl+F5: login, Dashboard, Inventaris, Permasalahan, Maintenance, Dokumentasi Jaringan (klik satu baris di tiap daftar), `/lapor`, dan menu di HP.

## Kembalikan bila bermasalah
```bat
git checkout main
xcopy C:\backup-smileit\build-sebelum-ui public\build /E /I /Y
php artisan view:clear
```
