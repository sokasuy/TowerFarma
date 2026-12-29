# Changelog TowerFarma

Semua perubahan pada project ini, urut dari yang paling lama. Waktu dalam WIB (UTC+7).

Perubahan pada 28 Desember 2026 mulai pukul 19.22 sudah di-commit di branch `feature/adminlte` (commit `9339408`, "commit ketiga"). Jamnya adalah jam permintaan atau perkiraan dari urutan pengerjaan.

## Kondisi saat ini

- Laravel 13, PHP 8.5, Blade dengan `colorlibhq/adminlte-laravel` (AdminLTE 4, Bootstrap 5.3).
- Autentikasi memakai Laravel Fortify: login, reset password, dan 2FA.
- Database PostgreSQL `is_towerfarma`, dipakai bersama aplikasi desktop.
- Manajemen user dan role dari web.
- Form karyawan (`msemployee`): daftar, tambah, dan ubah.
- Form Master General (`msgeneral`): daftar, tambah, dan ubah; kategori terkunci hanya bisa dibaca.
- Form Master Cabang (`msbranch`), Master Role Right (`msroleright`), dan Master Form List (`msformlist`): daftar, tambah, dan ubah.
- Akses setiap form mengikuti Master Role Right sesuai role user yang login; `superuser` selalu punya semua hak.
- Reset password lewat email hanya untuk superuser.
- User dan cabang punya masa aktif (`startdate`, `enddate`). User di luar masa aktif tidak bisa login.
- Isian bebas boleh otomatis huruf besar. `userid` dan pilihan dropdown dari tabel lain mengikuti huruf besar kecil sumbernya.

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

### 29 Desember 2026

### 18.07: form Master General dan aturan huruf besar (belum di-commit)

**Ditambahkan**

- Menu **Master Data > Master General** untuk `superuser` dan `admin`: daftar, filter kategori, pencarian, tambah, dan ubah. Tidak ada hapus.
- Pilihan kategori diambil dari `msgeneralcategorylist`. Kategori terkunci tidak bisa ditambah atau diubah (dicegah juga di server).
- Kode dan keterangan disimpan dalam huruf besar. Keterangan tidak boleh ganda dalam satu kategori.

**Diubah**

- Form karyawan: jenis kelamin, status, agama, golongan darah, cabang, dan `userid` tidak lagi dipaksa huruf besar.
- Aturan huruf besar ini ditambahkan ke `CLAUDE.md`.
- Migrasi untuk test dan instalasi kosong dilengkapi: kolom `msgeneral` menyamai database asli, ditambah tabel `msgeneralcategorylist`.

### 19.25: Master Cabang, Master Role Right, Master Form List, dan masa aktif user (belum di-commit)

**Ditambahkan**

- **Master Data > Master Cabang**: kode dan nama cabang tidak boleh kembar (tanpa membedakan huruf besar kecil); kode tidak bisa diubah. Kota dan provinsi dari `msgeneral`. Isian area tidak ditampilkan dan nilainya tidak diubah. Telepon harus nomor Indonesia (rumah atau seluler). Tanggal mulai wajib dan minimal hari ini (WIB); tanggal selesai boleh kosong. Saat mengubah data, tanggal mulai lama boleh tetap.
- **Administrasi > Master Role Right**: hak melihat, menambah, memperbaharui, menghapus, dan mencetak per role dan form. Mencentang hak apa pun ikut mengaktifkan "melihat". Selain superuser tidak bisa mengatur hak `admin`, `superuser`, atau rolenya sendiri.
- **Administrasi > Master Form List**: nama form diawali `Form`, tidak boleh kembar, dan tidak bisa diubah. Nama form baru baru membatasi akses setelah halaman web-nya memakai nama itu.
- Master User: isian tanggal mulai dan tanggal selesai.

**Diubah**

- Semua form (Karyawan, Master General, Pengguna, Role, dan tiga form baru) memakai hak dari `msroleright`, menggantikan aturan lama "hanya admin dan superuser". Tanpa hak "memperbaharui", halaman ubah hanya bisa dibaca.
- Selain superuser tidak bisa mengubah role akunnya sendiri.
- User tidak bisa mengatur masa aktif akunnya sendiri sehingga tidak mencakup hari ini; superuser aktif terakhir tidak bisa diberi tanggal selesai.
- Form karyawan hanya menawarkan cabang yang masih aktif (ditambah cabang yang sedang dipakai).
- Aturan hak akses untuk form baru ditambahkan ke `CLAUDE.md`.

### 20.18 WIB: superuser terakhir dan reset password (belum di-commit)

- Harus selalu ada superuser tanpa tanggal selesai. Superuser terakhir tidak bisa diberi tanggal selesai, diturunkan, dinonaktifkan, atau dihapus, juga oleh superuser lain yang punya tanggal selesai.
- Reset password lewat email hanya untuk superuser aktif. Token lama tidak bisa dipakai jika role atau masa aktif sudah berubah.
- Email baru benar-benar terkirim setelah SMTP diisi di `.env` (sekarang `MAIL_MAILER=log`).

### 22.13 WIB: email lewat Resend (hanya `.env`)

- Pengiriman email dipindah dari `log` ke SMTP Resend (`smtp.resend.com`, port 587), pengirim `onboarding@resend.dev`.
- `MAIL_SCHEME=tls` diganti `smtp` karena `tls` ditolak Laravel. Login SMTP ke Resend berhasil; email belum dicoba dikirim.

## Perubahan pada database PostgreSQL

Perubahan ini berlaku langsung di database dan **tidak ikut dibatalkan** oleh git.

- Tabel bawaan Laravel dibuat (`users`, `sessions`, `cache`, `jobs`, `passkeys`, dan lainnya).
- Tabel `users` mendapat kolom `role` dan `is_active`.
- Akun pertama diberi role `superuser` dan ditandai sudah terverifikasi.
- Satu catatan migrasi bawaan paket AdminLTE tercatat di tabel `migrations` tanpa mengubah tabel lain.
- Tabel `msrole` tidak diubah saat pengerjaan. Role yang ditambahkan dari web akan masuk ke tabel ini.
- Migrasi tabel karyawan tercatat di tabel `migrations`; `msemployee`, `msgeneral`, dan `msbranch` tidak diubah.
- Tidak ada perubahan struktur pada 29 Desember. Form Master General menulis data ke `msgeneral`; `msgeneralcategorylist` hanya dibaca.
- `userid` lama yang sudah huruf besar tidak diubah.
- Migrasi `create_form_right_tables` dan `register_web_forms` dijalankan. Tidak ada perubahan struktur (tabel dan kolom sudah ada). Ditambahkan 7 baris ke `msformlist` dan 5 baris hak role `admin` ke `msroleright` (Karyawan, General, Cabang, User, Role: melihat, menambah, memperbaharui).
- Tabel `msuser` tidak ditulis. Di tengah pengerjaan muncul kolom `remember_token` dan `two_factor_*` pada tabel ini. Kolom itu tidak ditambahkan lewat pengerjaan ini, asalnya belum diketahui, dan isinya kosong saat diperiksa.

## Hal yang masih terbuka

- Pengirim `onboarding@resend.dev` hanya bisa mengirim ke email pemilik akun Resend; untuk penerima lain, verifikasi domain di Resend.
- Sebagian pesan bawaan Laravel masih berbahasa Inggris.
- Hak "menghapus" dan "mencetak" sudah tersimpan, tetapi belum ada tombol hapus atau cetak di web.
- Role `admin` belum diberi hak Master Role Right dan Master Form List.
- Kategori `provinsi` di `msgeneral` belum ada isinya.
- Tabel `passkeys` masih ada walaupun fiturnya sudah dihapus.
- Data karyawan menyimpan teks keterangan dari `msgeneral`. Jika keterangan (misalnya agama) diganti namanya, data karyawan lama tidak ikut berubah dan harus dipilih ulang saat diubah.
- Kolom `msgeneral.faktorqty` belum ada di form Master General.
