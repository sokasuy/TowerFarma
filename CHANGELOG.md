# Changelog TowerFarma

Semua perubahan pada project ini, urut dari yang paling lama. Waktu dalam WIB (UTC+7).

Perubahan pada 28 Desember 2026 mulai pukul 19.22 sudah di-commit di branch `feature/adminlte` (commit `9339408`, "commit ketiga"). Jamnya adalah jam permintaan atau perkiraan dari urutan pengerjaan.

## Kondisi saat ini

- Laravel 13, PHP 8.5, Blade dengan `colorlibhq/adminlte-laravel` (AdminLTE 4, Bootstrap 5.3).
- Autentikasi memakai Laravel Fortify: login, reset password, dan 2FA.
- Database PostgreSQL `is_towerfarma`, dipakai bersama aplikasi desktop.
- Manajemen user dan role dari web.
- Form karyawan (`msemployee`): daftar, tambah, dan ubah.

## Timeline

### 26 Desember 2026

| Waktu | Commit | Perubahan |
|---|---|---|
| 15.29 | `adfe780` | Commit awal repository. |
| 15.47 | `6f0d2bb` | Nama project di README diperbarui. |

### 28 Desember 2026: fondasi project

| Waktu | Commit | Perubahan |
|---|---|---|
| 18.37–18.40 | `96b3601`, `026d6e6` | Commit awal di komputer lokal. |
| 18.42 | `8568b88` | Penggabungan dengan branch `main` di GitHub. |
| 18.53 | `0562731` | Aplikasi Laravel 13 dengan React starter kit ditambahkan. |

### 19.22: setup Claude Code

- Setup Claude Code (model, subagent `search`, `grep`, `audit`, hook) diperiksa dan lolos.
- Satu perbaikan kecil pada `.claude/agents/grep.md`. Folder `.claude/` tidak dilacak git.

### 20.01: project tidak bisa di-build

- Penyebab: tabel Laravel belum ada di database PostgreSQL, dan server development lama masih berjalan.
- Migrasi bawaan Laravel dijalankan.

### 20.10–20.28: percobaan login memakai `msuser` (dibatalkan)

- Login diubah agar memakai tabel `msuser` milik aplikasi desktop.
- Dibatalkan atas permintaan: tabel `users` bawaan Laravel tetap dipakai.
- Tabel `sessions` dipulihkan dan catatan migrasi percobaan dihapus.
- Kodenya tersimpan di `git stash` dengan nama "login memakai msuser (dibatalkan)".

### 20.31: error SQLite saat web dibuka

- Penyebab: proses `artisan dev` lama masih membawa pengaturan SQLite. Proses itu dihentikan.

### 20.45–22.12: AdminLTE versi React (digantikan)

- Manajemen user pertama kali dibuat: tambah user, nonaktifkan, ganti password, input role ke `msrole`.
- Akses hanya untuk `superuser` dan `admin`.
- Registrasi publik dimatikan. Akun dibuat oleh admin dan langsung aktif.
- Kodenya tersimpan di `git stash` dengan nama "adminlte react".

### 22.14–22.46: pindah ke AdminLTE untuk Laravel (Blade)

**Ditambahkan**

- Paket `colorlibhq/adminlte-laravel`, beserta `admin-lte`, `bootstrap`, `bootstrap-icons`, `overlayscrollbars`, dan `@popperjs/core`.
- Halaman Blade: dashboard, pengguna, role, profil, keamanan, dan kode 2FA.
- Controller `DashboardController`, `Admin\UserController`, `Admin\RoleController`.
- `Admin\UserRequest`, model `Role`, dan middleware `EnsureUserIsActive`.
- Kolom `users.role` dan `users.is_active`.
- Migrasi `msrole` yang tidak mengubah apa pun jika tabelnya sudah ada.
- Terjemahan Indonesia di `lang/overrides/`.

**Diubah**

- Halaman login, reset password, dan konfirmasi password memakai tampilan AdminLTE.
- Build Vite hanya memuat aset AdminLTE.
- Menu demo, halaman `/docs`, serta ikon pesan dan notifikasi bawaan paket dimatikan.

**Dihapus**

- React, Inertia, Wayfinder, Tailwind, dan seluruh file di `resources/js` selain `adminlte.js`.
- Registrasi publik, verifikasi email, passkey, dan pengaturan tampilan versi starter kit.
- Test untuk fitur yang dihapus.

**File Claude Code**

- Laravel Boost otomatis membuang panduan dan skill Inertia, React, Wayfinder, dan Tailwind, serta memperbarui skill `infer-conventions`.

### 22.47: pembatasan pengelolaan admin

- Hanya `superuser` yang boleh mengubah, mengganti password, mengaktifkan, atau menonaktifkan akun `admin` dan `superuser`.
- Hanya `superuser` yang boleh memberi role `admin` atau `superuser`.
- Admin tetap bisa mengubah akunnya sendiri.

### 23.02: dokumentasi dan pembersihan

- File changelog ini dibuat.
- Worktree sisa pengecekan beserta branch `worktree-agent-*` dihapus.

### 23.08: aturan pencatatan perubahan

- `changelog.MD` diganti nama menjadi `CHANGELOG.md`.
- `CLAUDE.md` diberi instruksi agar setiap perubahan langsung dicatat di file ini. `CLAUDE.md` tidak dilacak git.

### 23.10–23.12: commit

- Pukul 23.10: semua perubahan sejak pukul 19.22 di-commit sebagai `9339408` ("commit ketiga").
- Pukul 23.12: catatan changelog ini diperbarui dan di-commit terpisah.

### 23.13: push ke GitHub

- Branch `feature/adminlte` di-push ke GitHub. Belum digabung ke `main`.

### 23.24: digabung ke main

- Branch `feature/adminlte` di-merge ke `main` dengan merge commit, lalu di-push ke GitHub.

### 23.26: perbaikan CI

- CI di `main` gagal pada `npm run check` karena pemeriksaan format mencakup `CHANGELOG.md`. File ini dikecualikan di `vite.config.ts`.

### 23.57: form karyawan (belum di-commit)

- Menu **Master Data > Karyawan** untuk `superuser` dan `admin`: daftar, pencarian, tambah, dan ubah. Tidak ada hapus.
- IDK dibuat otomatis: kode jenis kelamin (F/M) + tanggal masuk (YYMMDD) + nomor urut 4 digit mulai 0000. IDK tidak berubah saat data diubah.
- Validasi NIK dan No. KK (16 digit atau `-`), NPWP (20 digit atau kosong), No. HP, dan email.
- Pilihan jenis kelamin, status, agama, dan golongan darah diambil dari `msgeneral`; cabang dari `msbranch`.
- BPJS Ketenagakerjaan berupa pilihan ganda; No. BPJS Kesehatan wajib jika peserta.
- Jika RESIGN, tanggal berhenti = tanggal terakhir bekerja + 1 hari.
- Semua isian disimpan dalam huruf besar.
- Migrasi `msemployee`, `msgeneral`, dan `msbranch` hanya untuk test dan instalasi kosong.
- File `public/hot` sisa dev server yang sudah mati dihapus karena membuat halaman tampil tanpa CSS.

## Perubahan pada database PostgreSQL

Perubahan ini berlaku langsung di database dan **tidak ikut dibatalkan** oleh git.

- Tabel bawaan Laravel dibuat (`users`, `sessions`, `cache`, `jobs`, `passkeys`, dan lainnya).
- Tabel `users` mendapat kolom `role` dan `is_active`.
- Akun pertama diberi role `superuser` dan ditandai sudah terverifikasi.
- Satu catatan migrasi bawaan paket AdminLTE tercatat di tabel `migrations` tanpa mengubah tabel lain.
- Tabel `msrole` tidak diubah saat pengerjaan. Role yang ditambahkan dari web akan masuk ke tabel ini.
- Migrasi tabel karyawan tercatat di tabel `migrations`; `msemployee`, `msgeneral`, dan `msbranch` tidak diubah.
- Tabel `msuser` tidak ditulis. Di tengah pengerjaan muncul kolom `remember_token` dan `two_factor_*` pada tabel ini. Kolom itu tidak ditambahkan lewat pengerjaan ini, asalnya belum diketahui, dan isinya kosong saat diperiksa.

## Hal yang masih terbuka

- `MAIL_MAILER=log`, jadi email reset password belum terkirim sungguhan.
- Sebagian pesan bawaan Laravel masih berbahasa Inggris.
- Admin masih bisa menurunkan role miliknya sendiri.
- Tabel `passkeys` masih ada walaupun fiturnya sudah dihapus.
