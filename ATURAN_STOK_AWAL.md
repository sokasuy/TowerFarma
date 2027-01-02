# Aturan Stok Awal TowerFarma

Aturan untuk memasukkan stok awal dan HPP awal dari sistem lama, sebelum program dipakai trial.

Contoh di file ini memakai **transaksi pertama di DEC-26**, sehingga **bulan stok awal adalah NOV-26**. Kalau mulai di bulan lain, geser keduanya.

## Sebelum impor: hapus data percobaan

Skrip ini menghapus **semua** data transaksi pembelian dan pembayaran beserta turunannya (hutang, stok, HPP, expired, jurnal, status periode, lampiran faktur). Data master tidak disentuh.

- Jalankan **hanya** selagi isi tabel transaksi masih percobaan, dan **sebelum** stok awal diimpor. Skrip berhenti sendiri kalau stok awal sudah ada.
- Database dipakai bersama aplikasi desktop. Lihat hasil `select` pertama; kalau ada data asli, jangan lanjutkan.
- Data yang sudah dihapus dan di-`commit` tidak bisa dikembalikan. Backup database dulu.
- Jalankan di pgAdmin atau `psql`, dalam dua langkah.

**Langkah 1: lihat apa yang akan dihapus.** Jalankan blok ini sendiri.

```sql
select 'trpurchasing' as tabel, count(*) as baris, string_agg(distinct userid, ', ') as diisi_oleh from trpurchasing
union all select 'trpurchasingdetail', count(*), string_agg(distinct userid, ', ') from trpurchasingdetail
union all select 'trhutang', count(*), string_agg(distinct userid, ', ') from trhutang
union all select 'trpayment', count(*), string_agg(distinct userid, ', ') from trpayment
union all select 'trpaymentdetail', count(*), string_agg(distinct userid, ', ') from trpaymentdetail
union all select 'msitemexpirydate', count(*), string_agg(distinct userid, ', ') from msitemexpirydate
union all select 'trtransactionmaterial', count(*), string_agg(distinct userid, ', ') from trtransactionmaterial
union all select 'trhpp', count(*), string_agg(distinct userid, ', ') from trhpp
union all select 'trhppdetail', count(*), string_agg(distinct userid, ', ') from trhppdetail
union all select 'trjournaldetail', count(*), string_agg(distinct userid, ', ') from trjournaldetail where trxsource in ('FormPembelian', 'FormPembayaran')
union all select 'trperiodstatus', count(*), string_agg(distinct userid, ', ') from trperiodstatus where trxsource in ('FormPembelian', 'FormPembayaran')
union all select 'attachmentdokumen', count(*), string_agg(distinct userid, ', ') from attachmentdokumen where groupdata in ('FormPembelian', 'FormPembayaran');
```

**Langkah 2: hapus.** Jalankan seluruh blok ini. Baris terakhirnya `rollback`, jadi percobaan pertama tidak menghapus apa pun. Sisa baris per tabel tampil di tab **Messages** dan harus semuanya 0. Kalau sudah benar, ganti `rollback` menjadi `commit` lalu jalankan lagi.

```sql
begin;

do $$
begin
    if exists (select 1 from trtransactionmaterial where trxsource = 'STOK AWAL') then
        raise exception 'Stok awal sudah diimpor; skrip hapus tidak boleh dijalankan';
    end if;
end $$;

-- Header jurnal dulu, karena dicari lewat detailnya.
delete from trjournal where journalno in (select journalno from trjournaldetail where trxsource in ('FormPembelian', 'FormPembayaran'));
delete from trjournaldetail where trxsource in ('FormPembelian', 'FormPembayaran');

delete from trpaymentdetail;
delete from trpayment;

delete from msitemexpirydate where nofaktur in (select nofaktur from trpurchasing);
delete from trhutang where nofaktur in (select nofaktur from trpurchasing);

delete from trtransactionmaterial where trxsource = 'FormPembelian';
delete from trhppdetail where trxsource = 'FormPembelian';
delete from trhpp;
delete from trperiodstatus where trxsource in ('FormPembelian', 'FormPembayaran');
delete from attachmentdokumen where groupdata in ('FormPembelian', 'FormPembayaran');

delete from trpurchasingdetail;
delete from trpurchasing;

-- Periksa: semua harus 0.
do $$
begin
    raise notice 'sisa: faktur=%, detail=%, hutang=%, stok=%, hpp=%, hppdetail=%, periode=%, lampiran=%, pembayaran=%, detailbayar=%',
        (select count(*) from trpurchasing),
        (select count(*) from trpurchasingdetail),
        (select count(*) from trhutang),
        (select count(*) from trtransactionmaterial),
        (select count(*) from trhpp),
        (select count(*) from trhppdetail),
        (select count(*) from trperiodstatus where trxsource in ('FormPembelian', 'FormPembayaran')),
        (select count(*) from attachmentdokumen where groupdata in ('FormPembelian', 'FormPembayaran')),
        (select count(*) from trpayment),
        (select count(*) from trpaymentdetail);
end $$;

rollback;
```

**Sesudah `commit`:** SQL tidak bisa menghapus file. Hapus folder `attachmentdokumen/FormPembelian` dan `attachmentdokumen/FormPembayaran` di dalam folder lampiran (`ATTACHMENT_PATH`, default `resources/attachment`) di komputer server web, supaya file percobaan tidak menghalangi unggahan bernama sama pada faktur atau pembayaran baru.

## Aturan umum

1. Data stok awal ditaruh di bulan **sebelum** transaksi pertama. Kalau ditaruh di bulan yang sama, HPP-nya tertimpa hitungan pembelian.
2. Hanya item **stockable**.
3. `qty` dan `hpp` memakai **satuan utama** item. Contoh: kalau satuan utama BOTOL, 1 BOX isi 96 ditulis `qty` 96, dan `hpp` adalah harga per BOTOL.
4. `kodeitem`, `kodecabang`, dan `kodegudang` ditulis persis seperti di master, termasuk huruf besar kecilnya.
5. `periodname` berformat `MMM-yy` huruf besar dengan nama bulan Inggris: `JAN`, `FEB`, `MAR`, `APR`, `MAY`, `JUN`, `JUL`, `AUG`, `SEP`, `OCT`, `NOV`, `DEC`.
6. `userid` wajib diisi. `rid` dan `created_at` tidak perlu diisi.
7. Setiap item yang punya stok awal **harus** punya baris `trhpp`. Tanpa itu, stoknya tidak ikut hitungan HPP pertama.

## Ringkasan

| Tabel | Diisi? | Satu baris untuk |
|---|---|---|
| `trtransactionmaterial` | ya | setiap item per cabang dan gudang |
| `trhpp` | ya | setiap item (satu HPP untuk semua gudang) |
| `msitemexpirydate` | ya | setiap item per tanggal expired |
| `trperiodstatus` | ya | satu baris saja |
| `trhppdetail` | **tidak** | |
| `trhutang`, `trjournal`, `trjournaldetail`, `trpurchasing`, `trpurchasingdetail`, `trpayment`, `trpaymentdetail` | **tidak** | |

Impor ini tidak membuat jurnal. Saldo awal akunting diurus terpisah.

## trtransactionmaterial

| Kolom | Isi |
|---|---|
| `tanggal` | hari terakhir bulan stok awal, misalnya `2026-11-30` |
| `kodecabang`, `kodegudang` | lokasi stok |
| `kodeitem` | kode item |
| `qtyfactor` | `1` |
| `qty` | jumlah dalam satuan utama, positif |
| `satuan` | satuan utama item, ditulis persis seperti di master |
| `trxsource` | `STOK AWAL` |
| `trxsourcetable` | `STOK AWAL` |
| `trxsourcetablerid` | `0` |
| `userid` | pengisi data |

Jangan memakai `trpurchasingdetail` sebagai `trxsourcetable`: stok awal bisa ikut terhapus atau dibalik saat faktur pembelian diubah atau dibatalkan.

```sql
insert into trtransactionmaterial (tanggal, kodecabang, kodegudang, kodeitem, qtyfactor, qty, satuan, trxsource, trxsourcetable, trxsourcetablerid, userid)
values ('2026-11-30', 'KODECABANG', 'KODEGUDANG', 'KODEITEM', 1, 96, 'SATUAN UTAMA', 'STOK AWAL', 'STOK AWAL', 0, 'IMPOR');
```

## trhpp

| Kolom | Isi |
|---|---|
| `kodeitem` | kode item |
| `periodname` | `NOV-26` |
| `periodstart` | `2026-11-01` |
| `periodend` | `2026-11-30` |
| `hpp` | HPP per satuan utama, 2 desimal |
| `userid` | pengisi data |

Hanya **satu baris per item per bulan**. Database tidak menolak baris kembar, jadi periksa sebelum impor.

```sql
insert into trhpp (kodeitem, periodname, periodstart, periodend, hpp, userid)
values ('KODEITEM', 'NOV-26', '2026-11-01', '2026-11-30', 10.42, 'IMPOR');
```

## msitemexpirydate

| Kolom | Isi |
|---|---|
| `kodeitem` | kode item |
| `tglexpired` | tanggal expired |
| `nofaktur` | `STOK AWAL` |
| `cancelled` | `false` |
| `userid` | pengisi data |

Tabel ini tidak menyimpan qty. Tanggal expired yang sama untuk item yang sama cukup satu baris. Pembelian tidak bisa memakai no faktur `STOK AWAL`, sehingga baris ini tidak tertimpa.

```sql
insert into msitemexpirydate (kodeitem, tglexpired, nofaktur, cancelled, userid)
values ('KODEITEM', '2028-05-31', 'STOK AWAL', false, 'IMPOR');
```

## trperiodstatus

Satu baris `CLOSED` untuk bulan stok awal, supaya tidak bisa diisi transaksi.

```sql
insert into trperiodstatus (trxsource, periodname, perioddatestart, perioddateend, periodstatus, userid)
values ('FormPembelian', 'NOV-26', '2026-11-01', '2026-11-30', 'CLOSED', 'IMPOR');
```

Periode ini **jangan dibuka lagi** lewat form Period Status.

## trhppdetail: tidak diisi

`trhppdetail` hanya berisi transaksi yang mengubah HPP:

- baris pembelian (nilai positif), dan
- cancel beda bulan (nilai negatif).

HPP awal yang dibawa dari bulan lalu **tidak ditulis** sebagai baris di `trhppdetail`, jadi tidak ada `trxsource`, `trxsourcetable`, atau `trxsourcetablerid` untuk itu. Saat menghitung, program mengambil:

- **HPP sebelumnya** dari baris `trhpp` terakhir sebelum bulan itu, dan
- **qty awal** dari jumlah `trtransactionmaterial` (`qty x qtyfactor`) sebelum bulan itu.

```
HPP bulan ini = (qty awal x HPP sebelumnya + total trhppdetail bulan ini)
                / (qty awal + qty trhppdetail bulan ini)
```

## Sesudah impor

Baris `trhpp` untuk DEC-26 belum ada saat impor. Baris itu terbentuk saat pembelian pertama disimpan, untuk semua item yang punya baris `trhpp`.

**Kalau bulan transaksi pertama sudah berisi pembelian saat impor:** baris `trhpp` yang sudah ada tidak otomatis dihitung ulang. Sesudah impor, buka tiap faktur itu dan simpan ulang selagi periodenya masih `OPEN`. Faktur percobaan sebaiknya dihapus dulu dengan skrip di atas.

Periksa sebelum pembelian pertama:

```sql
-- Item yang punya stok awal tetapi belum punya HPP awal (harus kosong)
select distinct m.kodeitem
from trtransactionmaterial m
where m.trxsource = 'STOK AWAL'
  and not exists (select 1 from trhpp h where h.kodeitem = m.kodeitem and h.periodname = 'NOV-26');

-- HPP awal kembar (harus kosong)
select kodeitem from trhpp where periodname = 'NOV-26' group by kodeitem having count(*) > 1;
```
