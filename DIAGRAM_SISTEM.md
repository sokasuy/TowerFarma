# Diagram Sistem TowerFarma

Data flow diagram (DFD) dan entity relationship diagram (ERD) aplikasi web TowerFarma.

File ini diperbarui bersama setiap perubahan alur data, tabel, kolom, atau form (lihat `CLAUDE.md`).

Diagram ditulis dengan Mermaid. GitHub menampilkannya langsung; di VS Code pasang ekstensi pratinjau Mermaid.

Keterangan bentuk DFD: kotak = pihak luar, kotak bulat = proses, tabung = tempat data (tabel).

## DFD level 0 (konteks)

```mermaid
flowchart LR
    admin["Superuser / Admin"]
    petugas["Petugas"]
    email["Layanan email (Resend)"]
    desktop["Aplikasi desktop"]
    web(["TowerFarma Web"])
    db[("PostgreSQL is_towerfarma")]

    admin -- "user, role, hak akses" --> web
    petugas -- "data master, lampiran, pembelian, pembayaran, lampiran faktur, cancel" --> web
    web -- "daftar, stok, HPP" --> petugas
    web -- "email reset password (superuser)" --> email
    web <--> db
    desktop <--> db
```

## DFD level 1: akses dan data master

```mermaid
flowchart LR
    user["User"]
    p1(["1. Login dan hak akses"])
    p2(["2. Kelola data master"])
    p3(["3. Kelola lampiran"])
    d1[("users")]
    d2[("msrole, msroleright, msformlist")]
    d3[("msemployee, msgeneral, msbranch")]
    d4[("msitem, msitemunit, msconversionunit")]
    d5[("mswarehouse, mssupplier, msmanufacturer, mscoa, msbank")]
    d6[("attachmentmaster, attachmentdokumen")]
    d8[("trpurchasing")]
    d7[("trtransactionmaterial, msitemexpirydate")]
    folder[("Folder ATTACHMENT_PATH")]

    user -- "email, password, 2FA" --> p1
    d1 <-- "login, reset password, 2FA" --> p1
    d2 -- "hak per form" --> p1
    p1 -- "menu dan akses form" --> user

    user -- "isian master" --> p2
    p2 <--> d1
    p2 <--> d2
    p2 <--> d3
    p2 <--> d4
    p2 <--> d5
    d7 -- "cek stok, daftar expired" --> p2

    user -- "file" --> p3
    d3 -- "pemilik" --> p3
    d4 -- "pemilik" --> p3
    d5 -- "pemilik" --> p3
    d8 -- "pemilik" --> p3
    d9[("trhutang")] -- "sudah dibayar?" --> p3
    p3 <--> d6
    p3 <--> folder
```

## DFD level 1: simpan pembelian

```mermaid
flowchart LR
    user["Petugas"] -- "faktur dan barang" --> p4(["4. Simpan pembelian"])
    master[("Data master")] --> p4
    periode[("trperiodstatus")] -- "boleh diisi?" --> p4
    p4 --> beli[("trpurchasing, trpurchasingdetail")]
    p4 --> hutang[("trhutang")]
    p4 -- "stok masuk" --> stok[("trtransactionmaterial")]
    p4 --> exp[("msitemexpirydate")]
    p4 -- "qty dan nilai" --> hppd[("trhppdetail")]
    p4 --> jurnal[("trjournal, trjournaldetail")]
    p4 -- "buat OPEN, tutup bulan lama" --> status[("trperiodstatus")]
    p4 -- "item yang berubah" --> p7(["7. Hitung HPP bulanan"])
```

## DFD level 1: cancel pembelian

```mermaid
flowchart LR
    user["Petugas"] -- "tanggal dan keterangan cancel" --> p5(["5. Cancel pembelian"])
    beli[("trpurchasing, trpurchasingdetail")] --> p5
    periode[("trperiodstatus")] --> p5
    p5 -- "tandai cancel" --> faktur[("trpurchasing")]
    p5 -- "hapus" --> hutang[("trhutang")]
    p5 -- "baris stok balik (-1)" --> stok[("trtransactionmaterial")]
    p5 -- "tandai cancelled" --> exp[("msitemexpirydate")]
    p5 -- "bulan sama: hapus, beda bulan: baris negatif" --> hppd[("trhppdetail")]
    p5 -- "jurnal balik" --> jurnal[("trjournal, trjournaldetail")]
    p5 -- "buat OPEN, tutup bulan lama" --> status[("trperiodstatus")]
    p5 -- "item yang berubah" --> p7(["7. Hitung HPP bulanan"])
```

## DFD level 1: pembayaran hutang

```mermaid
flowchart LR
    user["Petugas"] -- "faktur, nominal, bank/kas" --> p10(["10. Simpan atau cancel pembayaran"])
    master[("msbank, mscoa, mssupplier")] --> p10
    beli[("trpurchasing")] -- "akun hutang, tgl faktur" --> p10
    periode[("trperiodstatus")] <--> p10
    p10 <-- "sisa faktur; tambah atau kembalikan nominalbayar" --> hutang[("trhutang")]
    p10 -- "tgl lunas: diisi saat lunas, dikosongkan saat batal" --> beli
    p10 --> bayar[("trpayment, trpaymentdetail")]
    p10 -- "jurnal bayar, pelunasan (1203), kerugian (7203), atau balik saat cancel" --> jurnal[("trjournal, trjournaldetail")]
    user -- "potong sisa ke faktur lain, atau catat kerugian" --> p10
```

## DFD level 1: periode dan HPP

```mermaid
flowchart LR
    user["Petugas"] -- "OPEN / CLOSED" --> p6(["6. Period Status"])
    stok[("trtransactionmaterial")] -- "cek transaksi sesudahnya" --> p6
    beli[("trpurchasing")] -- "cek transaksi sesudahnya" --> p6
    bayar[("trpayment")] -- "periode pembayaran: hanya cek pembayaran" --> p6
    p6 <--> periode[("trperiodstatus")]
    p6 -- "periode ditutup" --> p7(["7. Hitung HPP bulanan"])
    hppd[("trhppdetail")] --> p7
    stok -- "qty awal" --> p7
    periode -- "bulan yang harus punya baris" --> p7
    p7 <--> hpp[("trhpp")]
```

## DFD level 1: laporan

```mermaid
flowchart LR
    stok[("trtransactionmaterial")] --> p8(["8. Lihat Stok dan HPP"])
    hpp[("trhpp")] --> p8
    hppd[("trhppdetail")] --> p8
    p8 -- "daftar stok, HPP, pembuktian" --> user["Petugas"]
    jurnal[("trjournaldetail, mscoa")] --> p9(["9. Lihat dan telusuri jurnal"])
    p9 -- "jurnal per sumber, per no transaksi" --> user
```

## ERD

Database tidak memakai foreign key: semua relasi di bawah adalah relasi logis yang dijaga aplikasi. Kolom `created_at`, `updated_at`, `userid`, dan `superid` tidak ditulis. Semua tabel punya `rid`, kecuali `users` yang memakai `id`.

### Akses dan data umum

```mermaid
erDiagram
    msrole ||--o{ users : "rolename = role"
    msrole ||--o{ msroleright : "rolename = role"
    msformlist ||--o{ msroleright : "formname"
    msgeneralcategorylist ||--o{ msgeneral : "kategori"
    msbranch ||--o{ msemployee : "kodecabang"
    msbranch ||--o{ mswarehouse : "kodecabang"

    users {
        big id PK
        str name
        str email
        str role
        bool is_active
        date startdate
        date enddate
    }
    msrole {
        str rolename
    }
    msroleright {
        str role
        str formname
        bool melihat
        bool menambah
        bool memperbaharui
        bool menghapus
        bool mencetak
    }
    msformlist {
        str formname
        str displayname
        str groupmenucode
        str menucode
        str submenucode
    }
    msgeneralcategorylist {
        str kategori
        bool locked
    }
    msgeneral {
        str kategori
        str kode
        str keterangan
        small faktorqty
    }
    msbranch {
        str kodecabang
        str namacabang
        date startdate
        date enddate
    }
    mswarehouse {
        str kodecabang
        str kodegudang
        str namagudang
    }
    msemployee {
        str idk PK
        str nik
        str nama
        str kodecabang
        str statusbekerja
    }
```

`msemployee` menyimpan teks `keterangan` dari `msgeneral` (agama, pendidikan, dan lainnya), bukan kodenya.

### Item, akun, dan lampiran

```mermaid
erDiagram
    msitem ||--o{ msitemunit : "kodeitem"
    msitem ||--o{ msconversionunit : "kodeitem"
    msitem ||--o{ msitemexpirydate : "kodeitem"
    mscoa ||--o{ msitem : "noakun = noakunpersediaan"
    mscoa ||--o{ msbank : "noakun = bankaccount, bankcharge"
    msgeneral ||--o{ msitem : "kode tipe, kategori, jenis"
    msgeneral ||--o{ msbank : "keterangan = bankname"
    msgeneral ||--o{ mssupplier : "kode = jatuhtempo (kategori jatuh tempo)"
    msitem ||--o{ attachmentmaster : "kodeitem = kode"
    msemployee ||--o{ attachmentmaster : "idk = kode"
    mssupplier ||--o{ attachmentmaster : "kodesupplier = kode"
    msmanufacturer ||--o{ attachmentmaster : "namapabrik = kode"
    msbank ||--o{ attachmentmaster : "registryidbank = kode"
    trpurchasing ||--o{ attachmentdokumen : "nofaktur = nodokumen"
    trpayment ||--o{ attachmentdokumen : "nopembayaran = nodokumen"

    msitem {
        str kodeitem
        str namaitem
        str kodetipe
        str kodekategori
        str kodejenis
        bool stockable
        bool discontinue
        str noakunpersediaan
    }
    msitemunit {
        str kodeitem
        str satuan
        bool utama
    }
    msconversionunit {
        str kodeitem
        num qtyasal
        str satuanasal
        num qtytujuan
        str satuantujuan
    }
    msitemexpirydate {
        str kodeitem PK
        date tglexpired PK
        str nofaktur PK
        bool cancelled
        date tglcancel
    }
    mscoa {
        str noakun
        str namaakun
        str kelompok
        str tipe
        bool debit
        bool kredit
        bool discontinue
    }
    msbank {
        str registryidbank UK
        str bankname PK
        str norekening PK
        str namapemilik
        str bankaccount
        str bankcharge
    }
    mssupplier {
        str kodesupplier
        str namasupplier
        bool discontinue
        small jatuhtempo
    }
    msmanufacturer {
        str namapabrik
        bool discontinue
        date tgldiscontinue
    }
    attachmentmaster {
        str kode
        str groupdata
        str namafile
        str pathtofile
        str keterangan
    }
    attachmentdokumen {
        str jenisdokumen
        str nodokumen
        str groupdata
        str namafile
        str pathtofile
        str keterangan
    }
```

### Pembelian, stok, dan HPP

```mermaid
erDiagram
    mssupplier ||--o{ trpurchasing : "kodesupplier"
    mswarehouse ||--o{ trpurchasing : "kodecabang + kodegudang"
    trpurchasing ||--|{ trpurchasingdetail : "nofaktur"
    trpurchasing ||--o| trhutang : "nofaktur"
    trpayment ||--|{ trpaymentdetail : "nopembayaran"
    trhutang ||--o{ trpaymentdetail : "nofaktur"
    msbank ||--o{ trpayment : "registryidbank"
    mssupplier ||--o{ trpayment : "kodesupplier"
    trpurchasing ||--o{ msitemexpirydate : "nofaktur"
    msitem ||--o{ trpurchasingdetail : "kodeitem"
    msmanufacturer ||--o{ trpurchasingdetail : "namapabrik"
    trpurchasingdetail ||--o{ trtransactionmaterial : "trxsourcetablerid = rid"
    trpurchasingdetail ||--o{ trhppdetail : "trxsourcetablerid = rid"
    msitem ||--o{ trhpp : "kodeitem"

    trpurchasing {
        str nofaktur
        date tglfaktur
        num nominalfaktur
        num potongan
        str kodesupplier
        str kodecabang
        str kodegudang
        str noakun
        bool cancel
        date tglcancel
        str keterangancancel
        small jatuhtempo
        date tgljatuhtempo
        date tgllunas
    }
    trpurchasingdetail {
        big rid PK
        str nofaktur
        str kodeitem
        num qty
        str satuan
        str satuanstok
        num konversi
        num qtystok
        bool stockable
        num harga
        num total
        str namapabrik
        date tglexpired
        str noakundistribusi
    }
    trhutang {
        str nofaktur
        date tglfaktur
        num nominalfaktur
        num nominalbayar
        num sisafaktur
    }
    trpayment {
        str nopembayaran
        date tglpembayaran
        str registryidbank
        str kodesupplier "satu pembayaran satu supplier"
        num nominalpembayaran "uang yang dibayarkan"
        num nominalkerugian
        date tglkerugian
        bool cancel
        date tglcancel
        str keterangancancel
    }
    trpaymentdetail {
        str nopembayaran
        str nofaktur
        num nominalfaktur "nominal yang dibayar"
        date tglpelunasanfaktur
        bool cancel "potongan dibatalkan"
        date tglcancel
        str keterangancancel
    }
    trtransactionmaterial {
        date tanggal
        str kodecabang
        str kodegudang
        str kodeitem
        small qtyfactor
        num qty
        str satuan
        str trxsource
        str trxsourcetable
        big trxsourcetablerid
    }
    trhppdetail {
        str kodeitem
        str periodname
        num qty
        num nilai
        num total
        str trxsource
        str trxsourcetable
        big trxsourcetablerid
    }
    trhpp {
        str kodeitem
        str periodname
        date periodstart
        date periodend
        num hpp
    }
```

`qty` di `trtransactionmaterial` dan `trhppdetail` memakai satuan utama item. Stok = jumlah `qty x qtyfactor`.

### Jurnal dan periode

```mermaid
erDiagram
    trjournal ||--|{ trjournaldetail : "journalno"
    mscoa ||--o{ trjournaldetail : "noakun"
    mscoa ||--o{ trpurchasing : "noakun = akun hutang"
    mscoa ||--o{ trpurchasingdetail : "noakun = noakundistribusi"
    trpurchasing ||--o{ trjournaldetail : "baris hutang dan potongan"
    trpurchasingdetail ||--o{ trjournaldetail : "baris barang"
    trpaymentdetail ||--o{ trjournaldetail : "baris hutang"
    trpayment ||--o{ trjournaldetail : "baris bank/kas"
    msformlist ||--o{ trperiodstatus : "formname = trxsource"

    trjournal {
        str journalno
        date journaldate
    }
    trjournaldetail {
        str journalno
        date journaldate
        str notransaksi
        str deskripsitransaksi
        date tgltransaksi
        str noakun
        num debit
        num kredit
        str trxsource
        str trxsourcetable
        big trxsourcetablerid
    }
    trperiodstatus {
        str trxsource PK
        str periodname PK
        date perioddatestart
        date perioddateend
        str periodstatus
    }
```

## Daftar form

| Form | Menu | Tabel yang ditulis |
|---|---|---|
| `FormMasterKaryawan` | Master Data | `msemployee`, `attachmentmaster` |
| `FormMasterGeneral` | Master Data | `msgeneral` |
| `FormMasterCabang` | Master Data | `msbranch` |
| `FormMasterItem` | Inventory > Master | `msitem`, `msitemunit`, `msconversionunit`, `attachmentmaster` |
| `FormMasterGudang` | Inventory > Master | `mswarehouse` |
| `FormStok` | Inventory | hanya lihat |
| `FormHpp` | Inventory | hanya lihat |
| `FormMasterSupplier` | Pembelian > Master | `mssupplier`, `attachmentmaster` |
| `FormMasterPabrik` | Pembelian > Master | `msmanufacturer`, `attachmentmaster` |
| `FormPembelian` | Pembelian | `trpurchasing`, `trpurchasingdetail`, `trhutang`, `trtransactionmaterial`, `msitemexpirydate`, `trhpp`, `trhppdetail`, `trjournal`, `trjournaldetail`, `trperiodstatus`, `attachmentdokumen` |
| `FormPembayaran` | Pembelian | `trpayment`, `trpaymentdetail`, `trhutang`, `trpurchasing` (tgllunas), `trjournal`, `trjournaldetail`, `trperiodstatus`, `attachmentdokumen` |
| `FormMasterCOA` | Akunting > Master | `mscoa` |
| `FormMasterBank` | Akunting > Master | `msbank`, `attachmentmaster` |
| `FormJurnal` | Akunting | hanya lihat |
| `FormPeriodStatus` | Akunting | `trperiodstatus`, `trhpp` |
| `FormMasterUser` | Administrasi | `users` |
| `FormMasterRole` | Administrasi | `msrole` |
| `FormMasterRoleRight` | Administrasi | `msroleright` |
| `FormMasterFormList` | Administrasi | `msformlist` |
