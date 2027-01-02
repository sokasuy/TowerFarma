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
- Form Master COA (`mscoa`) di menu Akunting > Master: daftar, tambah, dan ubah.
- Form Master Item (`msitem`, `msitemunit`, `msconversionunit`) di menu Inventory > Master: daftar, tambah, dan ubah, dengan multi satuan dan konversi. Item stockable menampilkan daftar tgl expired.
- Form Master Gudang (`mswarehouse`) di menu Inventory > Master: daftar, tambah, dan ubah.
- Form Master Supplier (`mssupplier`) di menu Pembelian > Master: daftar, tambah, dan ubah.
- Form Master Pabrik (`msmanufacturer`) di menu Pembelian > Master: daftar, tambah, dan ubah.
- Form Period Status (`trperiodstatus`) di menu Akunting: daftar dan ubah status OPEN atau CLOSED; membuka kembali hanya jika periode sesudahnya tidak punya transaksi aktif.
- Form HPP (`trhpp`, `trhppdetail`) di menu Inventory: hanya lihat, dengan pembuktian hitungan.
- Form Stok di menu Inventory: hanya lihat, stok per item dan gudang.
- Form Pembelian (`trpurchasing`, `trpurchasingdetail`) di menu Pembelian: daftar, tambah, dan ubah; sekaligus mengisi hutang (`trhutang`), stok (`trtransactionmaterial`), dan HPP rata-rata bulanan (`trhpp`, `trhppdetail`) yang membawa stok dan HPP bulan sebelumnya. Barang stok wajib diisi tgl expired (`msitemexpirydate`).
- Pembelian otomatis membuat jurnal (`trjournal`, `trjournaldetail`) dan status periode (`trperiodstatus`), dan bisa diubah dan dibatalkan selama belum dibayar (sebagian pun tidak boleh). Faktur bisa diberi potongan (akun 5202).
- Master Bank (`msbank`) ada di Akunting > Master.
- Baris pembelian menyimpan qty dalam satuan utama (`satuanstok`, `konversi`, `qtystok`) dan stok menyimpan `satuan`. Faktur punya jatuh tempo (default dari Master Supplier) dan tanggal lunas yang mengikuti pembayaran.
- Form Pembayaran (`trpayment`, `trpaymentdetail`) di menu Pembelian: membayar satu atau beberapa faktur milik satu supplier, boleh dicicil atau lebih bayar (sisa di 1203: dipotongkan atau jadi kerugian 7203), bisa diubah dan dibatalkan, otomatis membuat jurnal dan mengisi `trhutang.nominalbayar` serta `sisafaktur`.
- Lampiran file di Master Karyawan, Item, Supplier, Pabrik, dan Bank (`attachmentmaster`) serta di Pembelian dan Pembayaran (`attachmentdokumen`).
- Akses setiap form mengikuti Master Role Right sesuai role user yang login; `superuser` selalu punya semua hak.
- Reset password lewat email hanya untuk superuser.
- Menu sidebar dikelompokkan dalam dropdown; web memakai ikon Apotek Tower Farma.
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

### 30 Desember 2026

### 10.26 WIB: menu dropdown dan ikon web (belum di-commit)

- Kelompok menu Master Data, Administrasi, dan Akun menjadi menu dropdown (submenu) seperti AdminLTE.
- Filter baru `App\Menu\SubmenuGateFilter`: hak akses juga diperiksa di dalam submenu, karena filter bawaan paket tidak memeriksanya. Menu induk tanpa submenu yang boleh dilihat disembunyikan.
- Ikon baru Apotek Tower Farma (cawan dan ular farmasi putih, latar biru, bingkai perak, sesuai contoh yang diberikan) di `favicon.svg`, `favicon.ico`, `apple-touch-icon.png`, sidebar, dan halaman login.
- Aturan menu untuk form baru di `CLAUDE.md` disesuaikan.

### 10.49 WIB: Master COA (belum di-commit)

- Form baru Master COA (`/master-coa`, form `FormMasterCOA`) untuk tabel `mscoa`: daftar, cari, tambah, dan ubah, mengikuti hak di `msroleright`.
- Grup menu baru Akunting > Master > Master COA.
- No akun wajib 4 digit, unik, dan tidak bisa diubah. Akhiran `00` wajib bertipe HEADER, selain itu wajib DETAIL.
- Kelompok diambil dari `msgeneral` kategori `kelompok coa`. Nama akun dijadikan huruf besar; keterangan disimpan apa adanya.
- Tambahan di luar ketentuan: isian wajib Saldo normal (Debit/Kredit) untuk kolom `debit` dan `kredit`.

### 11.51 WIB: Master Item (belum di-commit)

- Form baru Master Item (`/master-item`, form `FormMasterItem`): daftar, cari, tambah, dan ubah, mengikuti hak di `msroleright`.
- Kode item dibuat dari semua huruf konsonan nama item, hanya saat item ditambahkan, dan tidak berubah saat nama diganti. Nama yang menghasilkan kode yang sudah dipakai ditolak.
- Nama item tidak boleh kembar (huruf besar kecil diabaikan) dan disimpan dalam huruf besar.
- Tipe, kategori, dan jenis item menampilkan keterangan `msgeneral` tetapi menyimpan kode.
- Discontinue mengisi tanggal hari ini menurut WIB; tanggalnya tetap saat disimpan ulang dan dikosongkan saat centang dilepas.
- Akun persediaan: kelompok ASET, nomor 13xx, selain HEADER.
- Multi satuan dengan tepat satu satuan utama. Konversi cukup diisi satu arah; kebalikannya (1 satuan tujuan, 4 angka di belakang koma) disimpan otomatis.
- Tambahan di luar ketentuan: isian Jenis item (`kodejenis` wajib di database) dan centang Stockable.
- `RoleRightTest` tidak lagi memakai `FormMasterItem` sebagai nama contoh.

### 11.57 WIB: angka ikut dalam kode item (belum di-commit)

- Kode item sekarang dibuat dari huruf konsonan dan angka nama item, sehingga "X 250MG" menjadi `X250MG` dan "X 500MG" menjadi `X500MG`. Kode item yang sudah ada tidak berubah.

### 12.06 WIB: kode item bisa disesuaikan dan perbaikan phpstan (belum di-commit)

- Saat menambah item, kode item bisa diubah. Kalau dibiarkan, kode mengikuti nama. Saat mengubah item, kode tetap terkunci.
- Kode boleh huruf, angka, titik, `-`, dan `_` tanpa spasi; disimpan huruf besar dan tidak boleh kembar.
- Notifikasi kode kembar muncul setelah nama atau kode diisi, dengan link ke pop-up informasi item yang memakai kode itu (AJAX). Route baru `items.code.create` dan `items.show`.
- Empat error `phpstan` diperbaiki di `HasActivePeriod`, `UniqueIgnoringCase`, dan `EmployeeRequest`.
- Pesan error form Master Item memakai nama isian yang mudah dibaca, bukan nama teknis.

### 12.21 WIB: neraca, laba rugi, dan discontinue di Master COA (belum di-commit)

- Form Master COA mendapat centang Neraca, Laba rugi, dan Discontinue.
- Kolom baru `mscoa.tgldiscontinue` terisi tanggal hari ini (WIB) saat akun pertama kali dicentang Discontinue, dan dikosongkan jika centang dilepas. Akun discontinue diberi tanda di daftar.

### 12.32 WIB: akun discontinue (belum di-commit)

- Akun discontinue tidak lagi ditawarkan di pilihan akun persediaan Master Item, kecuali item yang sudah memakainya.
- Men-discontinue akun yang masih dipakai form master menampilkan peringatan; data baru disimpan setelah tombol Tetap simpan ditekan. Daftar pemakai ada di `Coa::USED_BY`.
- Aturan ini dicatat di `CLAUDE.md`.

### 12.36 WIB: peringatan akun persediaan discontinue (belum di-commit)

- Saat membuka item yang akun persediaannya sudah discontinue di `mscoa`, muncul peringatan berisi akun dan tanggal discontinue-nya.

### 12.42 WIB: menu Inventory (belum di-commit)

- Grup menu baru Inventory > Master > Master Item. Master Item dipindahkan dari Master Data.

### 12.55 WIB: Master Gudang (belum di-commit)

- Form baru Master Gudang (`/master-gudang`, form `FormMasterGudang`) di menu Inventory > Master: daftar, cari, tambah, dan ubah, mengikuti hak di `msroleright`.
- Kode dan nama gudang isian bebas (huruf besar), tidak boleh kembar di cabang yang sama (huruf besar kecil diabaikan).
- Cabang dan kode gudang tidak bisa diubah setelah disimpan.
- `RoleRightTest` memakai nama contoh `FormMasterContoh`.

### 14.03 WIB: Master Supplier (belum di-commit)

- Form baru Master Supplier (`/master-supplier`, form `FormMasterSupplier`): daftar, cari, tambah, dan ubah, mengikuti hak di `msroleright`.
- Grup menu baru Pembelian > Master > Master Supplier.
- Kode supplier otomatis dari huruf konsonan dan angka nama tanpa spasi. Saat menambah boleh diubah; sesudah disimpan terkunci.
- Kode dan nama supplier tidak boleh kembar (huruf besar kecil diabaikan).
- Kode, nama, alamat, dan contact person disimpan dalam huruf besar; telepon dan email apa adanya.

### 14.20 WIB: kode supplier memuat angka (belum di-commit)

- Kode supplier otomatis kini memuat konsonan dan angka, sama dengan kode item. Panjang maksimal mengikuti kolom, 255 karakter.

### 14.21 WIB: Master Pabrik (belum di-commit)

- Form baru Master Pabrik (`/master-pabrik`, form `FormMasterPabrik`) di menu Pembelian > Master: daftar, cari, tambah, dan ubah, mengikuti hak di `msroleright`.
- Nama pabrik disimpan dalam huruf besar dan tidak boleh kembar.
- Centang Discontinue mengisi tanggal hari ini (WIB); tanggalnya tetap saat disimpan ulang dan dikosongkan jika centang dilepas.

### 15.11 WIB: lampiran di Master Karyawan, Item, Supplier, dan Pabrik (belum di-commit)

- Tombol Lampiran di daftar dan halaman ubah membuka halaman lampiran per data: unggah banyak file (Office, PDF, gambar, GIF, video), ganti nama dan beri keterangan sebelum diunggah, lihat di pop-up, atau unduh untuk dibuka dengan aplikasi di perangkat.
- Melihat dan mengunduh butuh hak "melihat"; mengunggah butuh "memperbaharui". Lampiran hanya bisa diakses lewat data pemiliknya.
- File disimpan di `attachmentmaster/<form>/<kode>` di dalam folder `ATTACHMENT_PATH` (`.env`; kosong = `resources/attachment`). Folder itu tidak ikut git dan diberi `.htaccess` penolak akses langsung.
- Ganti nama pabrik ikut memindahkan lampirannya.
- Disk baru `attachment` di `config/filesystems.php`; `vite.config.ts` mengabaikan folder lampiran.

### 15.47 WIB: hapus dan ganti nama lampiran, batas 20 MB (belum di-commit)

- Lampiran tersimpan bisa diganti namanya (ekstensi tetap; hak "memperbaharui") dan dihapus beserta filenya (hak "menghapus").
- Banyak file bisa diunggah sekaligus, masing-masing paling besar 20 MB.
- Jika sebagian file ditolak, file yang berhasil langsung tampil di tabel.

### 16.45 WIB: pathtofile lampiran dimulai dari root project (belum di-commit)

- `attachmentmaster.pathtofile` sekarang disimpan mulai dari root TowerFarma (`resources/attachment/...`), bukan path lengkap. Folder lampiran di luar project tetap disimpan lengkap.

### 20.30 WIB: form Pembelian (belum di-commit)

- Form Pembelian di menu Pembelian (`FormPembelian`): daftar, tambah, dan ubah. Belum ada hapus.
- No faktur boleh diketik atau dikosongkan supaya dibuat sistem: `PUR#` + yymmdd tanggal faktur + 3 digit urut per tanggal. No faktur unik dan tidak bisa diubah.
- Total baris = qty x harga, nominal faktur = jumlah total; keduanya dihitung di server. Qty lebih dari 0, harga tidak negatif, maksimal 2 desimal, paling banyak 100 baris.
- Akun hutang hanya kelompok KEWAJIBAN; akun distribusi: persediaan (13xx), BEBAN OPERASIONAL, NON-OPERASIONAL, dan HPP 52xx. Akun HEADER dan discontinue tidak ditawarkan.
- Stok dan HPP hanya untuk item stockable, dengan qty dikonversi ke satuan utama item. HPP = total rupiah / total qty item dalam bulan itu (periode `DEC-26`), dihitung ulang saat faktur diubah.

### 21.28 WIB: jurnal, cancel, dan status periode untuk Pembelian (belum di-commit)

- Setiap simpan pembelian membuat jurnal: `journalno` = `JE` + yymmdd + 4 digit urut per tanggal; satu baris per barang (akun distribusi) dan satu baris hutang. Deskripsi berisi ringkasan faktur dipisah `|`; sisi debit/kredit mengikuti saldo default `mscoa`. Ubah faktur mengganti baris jurnal dengan nomor yang sama.
- Jurnal yang tidak seimbang ditolak (misalnya akun distribusi bersaldo default kredit: 5202, 7101, 7102).
- Tombol "Batalkan faktur" (hak menghapus), hanya untuk faktur yang belum dibayar: dibuat jurnal balik berawalan `CANCELLATION-`; stok, HPP, dan hutang faktur itu dihapus; faktur tetap tersimpan dengan status Dibatalkan.
- Status periode per sumber transaksi: periode baru dibuat `OPEN`, periode sebelumnya menjadi `CLOSED`.

### 21.38 WIB: aturan project dicatat di CLAUDE.md (belum di-commit)

- Aturan pabrik discontinue, lampiran, kolom transaksi stok, jurnal, dan status periode ditambahkan ke `CLAUDE.md`.

### 21.50 WIB: periode CLOSED, tanggal cancel, dan aturan ikut git (belum di-commit)

- Pembelian di periode CLOSED ditolak: tambah, ubah, dan memindahkan tanggal faktur keluar dari periode itu. Halaman faktur menjadi hanya baca.
- Cancel memakai isian tanggal cancel (default tanggal faktur). Jika periode faktur CLOSED, wajib diisi tanggal di periode OPEN; tidak boleh sebelum tanggal faktur, dan paling jauh hari ini atau akhir periode OPEN terakhir.
- Cancel di bulan yang berbeda dari faktur: stok dikeluarkan (`qtyfactor` -1) pada tanggal cancel, dan stok serta HPP bulan faktur tidak diubah. Di bulan yang sama, baris stok dan HPP faktur dihapus.
- `.gitignore`: `CLAUDE.md`, `.claude/agents`, dan `.claude/skills` sekarang dilacak git supaya aturan project terbaca di komputer lain.

### 22.02 WIB: form Period Status dan urutan menu (belum di-commit)

- Form Period Status di menu Akunting (`FormPeriodStatus`): daftar periode dan ubah status OPEN atau CLOSED. Baris tetap dibuat oleh transaksi.
- Submenu Master selalu paling awal di setiap grup menu (Pembelian dipindah ke bawah Master).

### 22.25 WIB: potongan faktur, keterangan cancel, dan aturan periode lama (belum di-commit)

- Form Pembelian mendapat isian "Potongan: retur & diskon (akun 5202)": nominal faktur = subtotal - potongan, potongan tidak boleh melebihi subtotal. Jurnalnya mendapat baris 5202; total baris barang dan HPP tidak berkurang.
- Akun bersaldo default kredit (5202, 7101, 7102) tidak lagi ditawarkan sebagai akun distribusi.
- Cancel faktur mendapat isian "Keterangan cancel (opsional)".
- Bulan lama yang belum punya baris periode dibuat `CLOSED` jika bulan sesudahnya sudah punya transaksi.
- Di Period Status, periode `CLOSED` hanya bisa dibuka jika periode sesudahnya tidak punya transaksi aktif (semuanya dibatalkan di bulannya sendiri).

### 22.37 WIB: HPP awal dari bulan sebelumnya dan aturan cancel (belum di-commit)

- HPP bulanan sekarang membawa stok dan HPP bulan sebelumnya: (stok awal x HPP sebelumnya + pembelian bulan itu) / (stok awal + qty masuk).
- Selama periode faktur belum CLOSED, cancel hanya bisa di bulan yang sama dengan faktur.
- Cancel di bulan lain hanya jika periode faktur CLOSED, dengan peringatan dan centang konfirmasi. HPP bulan tanggal cancel dikurangi lewat baris `trhppdetail` bernilai negatif.

### 23.04 WIB: baris HPP setiap bulan dan penerusan perubahan (belum di-commit)

- Setiap item yang punya HPP sekarang punya satu baris `trhpp` per bulan, juga bulan tanpa pembelian. Begitu periode ditutup (oleh transaksi bulan berikutnya, cancel, atau manual di Period Status), baris bulan berikutnya langsung dibuat.
- Perubahan pada bulan lama yang dibuka kembali diteruskan ke HPP semua bulan sesudahnya.

### 23.30 WIB: tanggal expired di Pembelian dan Master Item (belum di-commit)

- Form Pembelian mendapat isian "Tgl expired" per baris; wajib untuk item stockable. Saat disimpan, `msitemexpirydate` ikut diisi; saat faktur dibatalkan, barisnya ditandai `cancelled` dan `tglcancel`.
- Master Item (item stockable) menampilkan tanggal expired yang tidak dibatalkan.
- Item tidak bisa diubah dari stockable menjadi non-stockable kalau sudah ada transaksi stok di `trtransactionmaterial`.

### 23.45 WIB: cancel menambah baris stok balik (belum di-commit)

- Cancel faktur, juga di bulan yang sama, tidak lagi menghapus baris stok: ditambah baris `qtyfactor` -1 sehingga jumlahnya 0. Syarat membuka periode menghitung stok net per bulan.
- Item bisa dijadikan non-stockable kalau jumlah stoknya 0.
- No faktur `STOK AWAL` tidak bisa dipakai pembelian, karena dipakai untuk tanggal expired stok awal.

### 23.53 WIB: aturan stok awal (belum di-commit)

- File baru `ATURAN_STOK_AWAL.md`: cara mengisi data stok awal per tabel, beserta contoh SQL dan pemeriksaan sesudah impor.

### 31 Desember 2026

### 00.00 WIB: form HPP (belum di-commit)

- Form baru **Inventory > HPP** (`FormHpp`, hanya lihat): daftar HPP per item dan periode, dengan filter.
- Halaman detail menampilkan qty, HPP, dan value bawaan bulan sebelumnya, baris `trhppdetail` bulan itu, dan pembuktian hitungannya.

### 00.19 WIB: form Stok dan input barang pembelian berbentuk tabel (belum di-commit)

- Form baru **Inventory > Stok** (`FormStok`, hanya lihat): jumlah stok per item, cabang, dan gudang dalam satuan utama, dengan filter gudang dan pencarian item.
- Form Pembelian: baris barang sekarang berupa tabel. Item, pabrik, dan akun distribusi dipilih lewat jendela pop-up yang bisa dicari.

### 00.31 WIB: skrip hapus data percobaan dan diagram sistem (belum di-commit)

- `ATURAN_STOK_AWAL.md`: skrip SQL untuk menghapus data percobaan pembelian sebelum stok awal diimpor. Skrip belum dijalankan pada data asli.
- File baru `DIAGRAM_SISTEM.md`: data flow diagram, ERD, dan daftar form. Wajib ikut diperbarui saat sistem berubah (tercatat di `CLAUDE.md`).

### 00.49 WIB: lampiran di form Pembelian (belum di-commit)

- Tombol Lampiran di daftar dan halaman faktur Pembelian, memakai halaman lampiran yang sama dengan form master. Faktur yang sudah dibatalkan atau periodenya CLOSED tetap bisa diberi lampiran, mengikuti hak role.
- Disimpan di `attachmentdokumen` (`nodokumen` = no faktur, `groupdata` = `FormPembelian`, `jenisdokumen` = `PEMBELIAN`); file di `attachmentdokumen/FormPembelian/<no faktur>`.
- Skrip hapus data percobaan di `ATURAN_STOK_AWAL.md` ikut menghapus baris lampiran pembelian; foldernya dihapus manual.

### 00.59 WIB: lampiran faktur yang sudah dibayar dikunci (belum di-commit)

- Kalau pembelian sudah dibayar (penuh atau sebagian), lampirannya tidak bisa dihapus atau diganti namanya; lampiran baru tetap bisa ditambah.

### 10.48 WIB: form Jurnal dan telusur jurnal per transaksi (belum di-commit)

- Menu baru Akunting > Jurnal (`FormJurnal`, hanya lihat): tabel jurnal dengan no dan nama akun, filter sumber transaksi, tanggal, dan pencarian.
- Klik no transaksi (atau tombol Jurnal di Pembelian) menampilkan semua jurnal transaksi itu dari yang pertama beserta saldo per akun.
- Aturan baru di `CLAUDE.md`: detail selalu ditampilkan berbentuk tabel. Usulan (belum disetujui): transaksi lanjutan menulis no dokumen asal di `notransaksi`.

### 11.17 WIB: satuan dan konversi Master Item berbentuk tabel (belum di-commit)

- Satuan dan konversi satuan di Master Item tampil sebagai tabel.
- Konversi kebalikan yang dibuat otomatis ikut ditampilkan di kolom "Kebalikan (otomatis)", dengan warna baris yang sama dengan kolom lain.

### 1 Januari 2027

### 18.26 WIB: Master Bank (belum di-commit)

- Form Master Bank di Akunting > Master, dengan lampiran. Form: `FormMasterBank`.
- Registry ID otomatis dari 3 digit depan dan 3 digit belakang no rekening, dan harus unik. No rekening disimpan sebagai angka saja, minimal 6 digit.
- Nama bank dipilih dari Master General kategori `bank & kas`, dengan huruf besar kecil sesuai sumbernya.
- Akun bank: kelompok ASET nomor 11xx. Akun bank charge: hanya 6502, boleh kosong.
- Mendiscontinue akun yang dipakai Master Bank menampilkan peringatan.
- Hasil review: migrasi `register_master_bank_form` kini mengisi `submenucode` = `mnSubMaster` seperti form master lain. Hanya berlaku untuk instalasi baru; baris di database yang sudah ada belum diubah.

### 18.40 WIB: agent review untuk bug dan celah keamanan (belum di-commit)

- `.claude/agents/review.md`: subagent `review` (Opus 5.6) memeriksa bug dan celah keamanan, memperbaiki temuan yang jelas, dan hanya melaporkan temuan aturan bisnis.
- `CLAUDE.md`: aturan kapan `review` dijalankan (login, role dan hak, lampiran, stok, jurnal, HPP, periode, route atau form baru). Dibuat di branch `chore/claude-review-agent`.

### 19.31 WIB: Registry ID bank unik dan tetap (belum di-commit)

- Database menolak `registryidbank` kembar (unique index).
- Saat tambah bank, Registry ID tetap otomatis 3+3 digit. Kalau sudah dipakai bank lain, muncul peringatan dan ID bisa diketik sendiri.
- Registry ID tidak berubah setelah bank dibuat, sehingga ganti no rekening tidak memindahkan folder lampiran.
- No rekening yang sama di bank yang sama ditolak dengan pesan di form.
- Hasil review: Registry ID yang sudah diketik tidak lagi tertimpa pratinjau saat no rekening diubah lalu dikembalikan.
- Dikonfirmasi: akun bank tetap ASET 11xx dan akun bank charge tetap 6502.

### 21.38 WIB: form Pembayaran hutang (belum di-commit)

- Form Pembayaran di menu Pembelian (`FormPembayaran`). No pembayaran `PAY` + yymmdd + 4 digit yang mulai lagi tiap tanggal.
- Satu pembayaran bisa berisi banyak faktur. Nominal per faktur terisi sisa faktur, boleh dikurangi (cicil), tidak boleh 0, negatif, atau melebihi sisa.
- Jurnal: satu baris hutang per faktur (debit) dan satu baris bank/kas sebesar total (kredit), `notransaksi` = no pembayaran.
- Pembayaran bisa diubah selama periodenya belum `CLOSED`. Cancel mengikuti aturan cancel pembelian: hutang dikembalikan dan dibuat jurnal balik.
- Pembelian: faktur yang sudah dibayar sekarang juga tidak bisa **diubah** (sebelumnya hanya cancel yang ditolak). Penyimpanan pembelian mengisi `trhutang.sisafaktur`.
- Jurnal (`Journal::write`): nilai negatif masuk ke sisi kebalikan saldo default akun.
- Hasil review: no faktur yang mirip angka sama (misalnya `0012` dan `12`) tidak lagi ditolak sebagai kembar, dan faktur pada pembayaran yang dibatalkan tetap tampil setelah pembeliannya juga dibatalkan.
- Enter di kotak cari faktur tidak lagi menyimpan pembayaran.

### 22.36 WIB: aturan periode dan tanggal Pembayaran (belum di-commit)

- Periode Pembayaran berdiri sendiri: pembelian dan stok tidak menutup atau menghalangi periode pembayaran.
- Tanggal pembayaran tidak bisa diubah sesudah disimpan.
- Pembayaran yang dibatalkan di bulan lain membuat periodenya tidak bisa dibuka lagi.
- Tanggal cancel pembelian harus sama atau sesudah tanggal cancel pembayarannya.
- Tanggal faktur dan tanggal pembayaran tidak boleh melebihi hari ini.
- No faktur berpola no pembayaran (`PAY` + 10 angka) ditolak.
- `trpaymentdetail.tglpelunasanfaktur` (ditambahkan di database, wajib diisi) sementara diisi sama dengan tanggal pembayaran; belum bisa diubah dari form.
- Pesan saat periode pembayaran tidak bisa dibuka lagi disesuaikan.

### 23.22 WIB: kelebihan bayar, tanggal pelunasan, dan peringatan periode (belum di-commit)

- Form Pembayaran punya isian **Nominal dibayar** yang boleh melebihi total faktur. Sisanya masuk akun 1203 dan hanya boleh untuk satu supplier.
- Tiap faktur punya **tanggal pelunasan** (awalnya sama dengan tanggal pembayaran, tidak boleh sebelumnya). Kalau berbeda, uang keluar dijurnal ke 1203 pada tanggal pembayaran, lalu hutang dilunasi dari 1203 pada tanggal pelunasan.
- Sisa bisa dipotongkan ke faktur lain, juga setelah periode pembayarannya `CLOSED`, atau dicatat sebagai kerugian (7203) dengan jurnal otomatis. Daftar pembayaran bisa disaring yang masih punya sisa.
- Faktur tidak bisa dibayar ulang dengan tanggal sebelum cancel pembayaran lamanya.
- Periode pembayaran tidak bisa dibuka lagi kalau ada tanggal bayar, pelunasan, kerugian, atau cancel sesudahnya.
- Tanggal cancel (semua form) tidak boleh melebihi hari ini.
- Form Pembelian dan Pembayaran menampilkan peringatan sebelum menyimpan tanggal yang akan menutup periode sebelumnya.

### 23.30 WIB: perbaikan hasil review form Pembayaran (belum di-commit)

- Isian **Nominal dibayar** tidak lagi terisi otomatis selagi dikosongkan untuk diketik ulang.
- Saat memotong sisa ke beberapa faktur, faktur yang dicentang setelah sisanya habis tidak lagi diisi nominal penuh.
- Tanggal cancel pembayaran awalnya sama dengan tanggal pelunasan terakhir, bukan tanggal pembayaran yang pasti ditolak.
- Aturan "periode belum `CLOSED` hanya boleh cancel di bulan pembayaran" sekarang juga benar-benar diperiksa di dalam antrean; sebelumnya periodenya sudah ditutup lebih dulu oleh tanggal cancel.

### 2 Januari 2027

### 00.10 WIB: satu pembayaran satu supplier (belum di-commit)

- Supplier dipilih di form Pembayaran dan disimpan di `trpayment.kodesupplier`; faktur supplier lain ditolak.
- Sesudah disimpan, rekening, supplier, nominal dibayar, dan tanggal pembayaran tidak bisa diubah.
- Satu faktur boleh punya lebih dari satu baris pada pembayaran yang sama (saat diubah atau memotong sisa). Baris lama yang tidak diubah tidak terhalang tanggal cancel pembayaran lain.
- Tanggal kerugian awalnya hari ini, paling awal tanggal pembayaran, paling lambat hari ini, dan tidak boleh di periode pembayaran yang `CLOSED`.
- Dalam satu kali simpan, pelunasan pada tanggal yang sama digabung dalam satu jurnal dengan satu baris 1203. Potong sisa yang dilakukan terpisah tetap menjadi jurnal sendiri.
- Daftar pembayaran menampilkan kolom supplier.
- Perbaikan hasil review: saat pembayaran diubah, nominal dengan notasi pangkat (misalnya `1e999999999`) ditolak; sebelumnya kiriman seperti itu menghabiskan memori PHP (error 500).

### 00.44 WIB: batalkan potongan, satu user per edit, dan akun bank terkunci (belum di-commit)

- Form Pembayaran: tombol **Batalkan potongan** per faktur. Barisnya hilang dari form, hutang dan sisa pembayaran kembali, jurnal asal tetap dan ditambah jurnal balik untuk faktur itu. Pembayaran yang punya potongan dibatalkan tidak bisa di-edit lagi (pakai batalkan potongan dan potong sisa).
- Pembayaran dan Pembelian: satu transaksi hanya bisa diubah satu user. User lain melihatnya read only beserta nama yang sedang membuka. Kunci lepas saat halaman ditutup atau disimpan (paling lama 3 menit kalau browser mati).
- Master Bank: akun bank yang sudah dipakai transaksi tidak bisa diganti.
- Perbaikan hasil review: isian dari halaman edit yang sudah basi tidak bisa lagi disimpan ulang menimpa perubahan user lain. Sebelumnya, sesudah ditolak, isian lama tampil lagi dengan kunci baru sehingga klik Simpan kedua diterima.

### 01.05 WIB: kunci tanggal/supplier faktur dan kunci edit (belum di-commit)

- Pembelian yang punya riwayat pembayaran (termasuk yang sudah dibatalkan) tidak bisa diubah tanggal faktur dan suppliernya.
- Kunci edit hanya diambil kalau halaman user itu punya tombol aksi; akses lihat saja tidak mengunci. User yang hanya punya hak menghapus sekarang ikut mengunci.

### 17.25 WIB: satuan stok, jatuh tempo, dan tanggal lunas (belum di-commit)

- `trpurchasingdetail` sekarang mengisi `satuanstok` (satuan utama), `konversi` (1 kalau dibeli dalam satuan utama), dan `qtystok`. `trtransactionmaterial` mengisi `satuan`, juga pada baris balik saat cancel. Konversi qty ke satuan utama di stok sudah berjalan sebelumnya.
- Barang non stok yang tidak punya konversi ke satuan utama: ketiga kolom itu dikosongkan.
- Master Supplier: `jatuhtempo` wajib diisi, pilihannya dari `msgeneral` kategori `jatuh tempo` (yang disimpan kolom `kode` = jumlah hari).
- Pembelian: `jatuhtempo` terisi dari supplier dan boleh diubah; `tgljatuhtempo` = tanggal faktur + jatuh tempo, dihitung server.
- `trpurchasing.tgllunas` diisi tanggal pelunasan terakhir saat faktur lunas, dan dikosongkan lagi kalau pembayaran, potongan, atau nominalnya dibatalkan.
- Database: migration `2027_01_02_200000` membuat kolom yang belum ada dan mengisi data lama yang masih kosong. Jalankan `php artisan migrate` di setiap komputer.
- Perbaikan hasil review: pilihan jatuh tempo selalu mengirim `kode` (`keyed` di `components/select.blade.php`). Sebelumnya, kalau kodenya hanya `0` atau 0, 1, 2 berurutan, yang terkirim keterangannya sehingga form selalu ditolak.

### 2 Januari 2027, 18.05 WIB: satuan utama terkunci, kode jatuh tempo, dan lampiran pembayaran (belum di-commit)

- Master Item: satuan utama tidak bisa dipindah atau diganti kalau item sudah punya transaksi atau HPP. Angka konversi tetap bisa diubah.
- Pembelian: baris lama yang item dan satuannya tetap memakai `konversi` saat dibeli; konversi baru hanya untuk transaksi berikutnya.
- Barang non stok: `satuanstok`, `konversi`, dan `qtystok` dikosongkan.
- Master General kategori `jatuh tempo`: kode wajib, angka bulat jumlah hari, dan tidak boleh kembar.
- Pembayaran punya lampiran (`attachmentdokumen`, `jenisdokumen` `PEMBAYARAN`); skrip hapus data percobaan ikut menghapusnya.
- Perbaikan hasil review: satuan di baris pembelian lama yang sudah dihapus dari Master Item tetap tampil dan bisa disimpan dengan `konversi` lamanya. Sebelumnya browser diam-diam memilih satuan utama, sehingga 2 BOX bisa tersimpan sebagai 2 STR.
- Perbaikan hasil review: pemeriksaan kunci satuan utama di server membaca baris satuan yang sama dengan yang disimpan, jadi tidak bisa dilewati dengan kunci baris buatan yang memuat titik.

### 2 Januari 2027, 21.43 WIB: data yang sudah dipakai transaksi dikunci (belum di-commit)

- Master General: jatuh tempo yang sudah dipakai faktur hanya bisa dibaca (kode, keterangan, dan kategori).
- Master Item: satuan bukan utama yang sudah dipakai transaksi tidak bisa diganti atau dihapus.

### 2 Januari 2027, 21.50 WIB: pemeriksaan ulang saat menyimpan item (belum di-commit)

- Penyimpanan Master Item masuk antrean yang sama dengan transaksi, dan kunci satuan serta stok diperiksa lagi tepat sebelum disimpan.
- Diputuskan: jatuh tempo yang baru dipakai supplier (belum ada fakturnya) tetap boleh diubah.

### 2 Januari 2027, 22.23 WIB: migration untuk tabel aplikasi desktop (belum di-commit)

- `2027_01_02_300000_create_desktop_app_tables.php` membuat `attachmentkaryawan`, `mscustomvalueset`, `msrequestlist`, `msrolerequestaccess`, `msuser`, `msuseraccess`, dan `msvalueset` hanya bila tabelnya belum ada, sehingga instalasi kosong ikut memilikinya. `xxxmsformlist` sengaja tidak dibuatkan.
- Kolom dan primary key sama dengan database saat ini (dicek di schema sementara yang di-rollback). Satu-satunya beda: default `created_at` memakai `CURRENT_TIMESTAMP`, mengikuti migration lain, bukan `clock_timestamp()`.
- Migration belum dijalankan di database ini; `php artisan migrate` hanya akan mencatatnya tanpa mengubah tabel.

### 2 Januari 2027, 22.30 WIB: akses file project lewat Apache ditutup (di luar git)

- `G:\webserver\apache24\conf\httpd.conf` (diubah oleh pemilik project): folder `TowerFarma` ditolak kecuali `public`, semua folder `.git` di bawah `www` ditolak, dan daftar isi folder dimatikan. Perubahan ini tidak ikut git, jadi harus diulang di komputer lain.
- Hasil uji: `.env`, `.git`, `composer.json`, `storage/logs/laravel.log`, dan `is_telkomsel/.git` dijawab 403; `TowerFarma/public/` tetap bisa dibuka; `user TowerFarma.txt` sudah tidak bisa diakses (404).
- Diputuskan: `phpinfo.php` dibiarkan dulu.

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

- 30 Desember: migrasi `create_mscoa_table` tidak mengubah apa pun (tabel `mscoa` sudah ada). Migrasi `register_master_coa_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 30 Desember: migrasi `create_item_tables` tidak mengubah apa pun (`msitem`, `msitemunit`, `msconversionunit` sudah ada). Migrasi `register_master_item_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 30 Desember: migrasi `add_tgldiscontinue_to_mscoa_table` menambah kolom `tgldiscontinue` (date, boleh kosong) pada `mscoa`. Data lama tidak diubah.
- 30 Desember: migrasi `move_master_item_form_to_inventory` mengubah `groupmenucode` dan `submenucode` baris `FormMasterItem` di `msformlist` menjadi `mnGroupInventory` dan `mnSubMaster`.
- 30 Desember: migrasi `create_mswarehouse_table` tidak mengubah apa pun (tabel `mswarehouse` sudah ada). Migrasi `register_master_warehouse_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 30 Desember: migrasi `create_mssupplier_table` tidak mengubah apa pun (tabel `mssupplier` sudah ada). Migrasi `register_master_supplier_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 30 Desember: kolom `mssupplier.kodesupplier` diperlebar menjadi 255 karakter langsung di database (bukan lewat migrasi web).
- 30 Desember: migrasi `create_msmanufacturer_table` menambah kolom `tgldiscontinue` (date, boleh kosong) pada `msmanufacturer`; data lama tidak diubah. Migrasi `register_master_manufacturer_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 30 Desember: migrasi `create_attachmentmaster_table` tidak mengubah apa pun (tabel `attachmentmaster` sudah ada).
- 30 Desember: migrasi `make_attachment_paths_relative` mengubah `pathtofile` 6 baris di `attachmentmaster` menjadi path dari root project. File tidak dipindah.

- 30 Desember: migrasi `create_purchasing_tables` tidak mengubah apa pun (6 tabel transaksi sudah ada). Migrasi `change_trtransactionmaterial_qty_to_decimal` mengubah `trtransactionmaterial.qty` dari bigint menjadi numeric(20,2); tabel masih kosong. Migrasi `register_purchasing_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 30 Desember: migrasi `create_journal_period_tables` tidak mengubah apa pun (tabel sudah ada). Migrasi `add_journal_account_and_purchasing_cancel` menambah `trjournaldetail.noakun` (boleh kosong), `trpurchasing.cancel` (awal false), dan `trpurchasing.tglcancel`.

- 30 Desember: migrasi `register_period_status_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 30 Desember: migrasi `add_discount_and_cancel_note_to_trpurchasing` menambah `trpurchasing.potongan` (numeric(20,2), awal 0) dan `trpurchasing.keterangancancel` (boleh kosong).

- 30 Desember: migrasi `create_msitemexpirydate_table` tidak mengubah apa pun (tabel `msitemexpirydate` dan kolom `trpurchasingdetail.tglexpired` sudah ada).

- 31 Desember: migrasi `register_hpp_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 31 Desember: migrasi `register_stock_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 31 Desember: migrasi `create_attachmentdokumen_table` tidak mengubah apa pun (tabel `attachmentdokumen` sudah ada).

- 31 Desember: migrasi `register_journal_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.

- 1 Januari 2027: migrasi `create_msbank_table` tidak mengubah apa pun (tabel `msbank` sudah ada). Migrasi `register_master_bank_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 1 Januari 2027: migrasi `add_unique_registryidbank_to_msbank` menambah unique index `msbank_registryidbank_unique` pada `msbank.registryidbank`. Aplikasi desktop tidak bisa lagi menyimpan ID kembar.
- 1 Januari 2027: migrasi `prepare_payment_tables` menambah `trpayment.cancel` (awal false), `tglcancel`, dan `keterangancancel`, serta mengisi `trhutang.sisafaktur` yang masih kosong dengan `nominalfaktur - nominalbayar`. Migrasi `register_payment_form` menambah 1 baris ke `msformlist`; tidak ada hak role yang ditambahkan.
- 1 Januari 2027: migrasi `add_overpayment_columns_to_payment_tables` menambah `trpayment.nominalkerugian` (awal 0) dan `tglkerugian`. `trpaymentdetail.tglpelunasanfaktur` dan akun 1203, 2103, 7103, 7203 sudah ditambahkan langsung di database.
- 2 Januari 2027: kolom `trpayment.kodesupplier` ditambahkan langsung di database; migrasi `add_supplier_to_trpayment` hanya menambahkannya di database yang belum punya (di sini tidak mengubah apa pun).
- 2 Januari 2027: migrasi `add_cancel_to_trpaymentdetail` menambah `trpaymentdetail.cancel` (awal false), `tglcancel`, dan `keterangancancel`.
- 2 Januari 2027: migrasi `add_stock_unit_and_due_date_columns` sudah dijalankan. Kolom `trpurchasingdetail.satuanstok`/`konversi`/`qtystok`, `trtransactionmaterial.satuan`, `mssupplier.jatuhtempo`, dan `trpurchasing.jatuhtempo`/`tgljatuhtempo`/`tgllunas` sudah ditambahkan manual sebelumnya; migrasi hanya mengisi data lama yang masih kosong (FA001: jatuh tempo 1 hari, jatuh tempo 01-01-2027).

## Hal yang masih terbuka

- Hak Pembayaran belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Penerimaan penjualan belum dibuat; nanti memakai 2103 dan 7103 dengan aturan yang sama seperti pembayaran.
- Aplikasi desktop harus mengisi `trpayment.kodesupplier`; pembayaran tanpa supplier hanya bisa dibatalkan, tidak bisa diubah atau dipotongkan di web.
- Aplikasi desktop perlu dicek terhadap `trpayment.nominalpembayaran` yang bisa lebih besar dari total detail, `nominalkerugian`, dan jurnal 1203.
- `msbank` masih kosong: isi Master Bank (termasuk kas) sebelum bisa menyimpan pembayaran.
- Aplikasi desktop perlu dicek terhadap `trpayment.cancel` dan sebaiknya mengisi `trhutang.sisafaktur` (kalau kosong, form Pembayaran menghitungnya dari nominal dikurangi yang sudah dibayar).
- Biaya bank (`msbank.bankcharge`) belum dipakai di form Pembayaran.
- Pengirim `onboarding@resend.dev` hanya bisa mengirim ke email pemilik akun Resend; untuk penerima lain, verifikasi domain di Resend.
- Sebagian pesan bawaan Laravel masih berbahasa Inggris.
- Hak "menghapus" dipakai untuk lampiran dan batal pembelian; hak "mencetak" belum dipakai di web.
- Role `admin` belum diberi hak Master Role Right dan Master Form List.
- Kategori `provinsi` di `msgeneral` belum ada isinya.
- Tabel `passkeys` masih ada walaupun fiturnya sudah dihapus.
- Data karyawan menyimpan teks keterangan dari `msgeneral`. Jika keterangan (misalnya agama) diganti namanya, data karyawan lama tidak ikut berubah dan harus dipilih ulang saat diubah.
- Kolom `msgeneral.faktorqty` belum ada di form Master General.
- Akun HEADER tidak boleh dipakai transaksi. Sudah diterapkan di form Pembelian; form transaksi berikutnya juga harus mengikutinya.
- Data `mscoa` perlu dicek: 2103 bertipe HEADER walau tidak berakhiran 00, dan 4900 bertipe DETAIL walau berakhiran 00. Keduanya tidak diubah; tipenya harus dibetulkan saat akun itu disimpan dari web.
- Aplikasi desktop belum tentu mengisi `mscoa.tgldiscontinue`.
- Hak Master COA belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak Master Item belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak Master Gudang belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak Master Supplier belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak Master Pabrik belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Pabrik yang discontinue tidak boleh menjadi pilihan di form transaksi. Sudah diterapkan di form Pembelian (faktur lama yang sudah memakai pabrik itu tetap bisa disimpan); form transaksi berikutnya juga harus mengikutinya.
- `G:/webserver/www/phpinfo.php` masih bisa dibuka siapa pun yang bisa mengakses port 80 dan menampilkan detail server. Dibiarkan dulu (keputusan 2 Januari 2027); hapus atau pindahkan kalau sudah tidak dipakai.
- Hak "menghapus" untuk hapus lampiran belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Aplikasi desktop belum tentu mengisi `msmanufacturer.tgldiscontinue`, dan `trpurchasingdetail` menyimpan nama pabrik, sehingga ganti nama tidak mengubah transaksi lama.
- Hak Pembelian belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Aplikasi desktop perlu dicek terhadap `trtransactionmaterial.qty` yang sekarang desimal.
- Stok awal dan HPP awal dari sistem lama belum dimasukkan; dikerjakan sebelum trial mengikuti `ATURAN_STOK_AWAL.md`.
- Hak Period Status belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak HPP belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Hak Stok belum diberikan ke role mana pun selain superuser; atur lewat Master Role Right.
- Aplikasi desktop belum tentu mengisi `trjournaldetail.noakun` dan memperhatikan `trpurchasing.cancel` serta `trpurchasing.potongan`.
- Aplikasi desktop perlu dicek terhadap baris `trhppdetail` bernilai negatif (cancel beda bulan), dan terhadap baris `trhpp` yang sekarang dibentuk web setiap bulan.
- Status periode berlaku per sumber transaksi. Sebelum menambah form stok kedua (misalnya Penjualan), perlu diputuskan cara menutup periode antar sumber supaya HPP yang sudah dipakai tidak berubah.
- No faktur harus unik untuk semua supplier, karena detail dan hutang hanya terhubung lewat `nofaktur`.
