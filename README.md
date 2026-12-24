# myrm

Aplikasi untuk mencari data booking pasien di RS AZRA.

## Cara kerja pencarian booking


Aturan pencariannya:

- Hanya booking dengan `pid >= 0` (PID negatif tidak diikutsertakan).
- Booking dianggap cocok jika **nama dan tanggal lahir** di data booking sama dengan yang dicari, atau **PID booking** terdaftar di tabel `person` dengan nama dan tanggal lahir yang sama.
- Nama poli diambil dari `department.name_formal`.
- Nama dokter diambil dari `person.name_real`.
- Hasil diurutkan dari jadwal yang paling baru.

### Query SQL

```sql
SELECT
    b.peid,
    b.kode_booking,
    b.tgl_janji,
    d.name_formal AS poli,
    doc.name_real AS doctor_name
FROM public.perjanjian b
LEFT JOIN public.department d ON d.did = b.did
LEFT JOIN public.person doc ON doc.pid = b.doctor_id
WHERE b.pid >= 0
  AND b.tgl_janji >= CURRENT_DATE
  AND (
      (b.nama = :name AND b.date_birth = :date_birth::date)
      OR b.pid IN (
          SELECT pid
          FROM public.person
          WHERE pid >= 0
            AND name_real = :name
            AND date_birth = :date_birth::date
      )
  )
ORDER BY b.tgl_janji DESC, b.peid DESC;
```

Keterangan penulisan:

- `b` adalah nama singkat (alias) untuk tabel `public.perjanjian`, supaya penulisan kolom cukup `b.peid`, `b.tgl_janji`, dan seterusnya. `b.peid` sama artinya dengan `perjanjian.peid`.
- `d` adalah alias untuk tabel `public.department`.
- `doc` adalah alias untuk tabel `public.person` yang berisi data dokter.
- `:name` diisi nama pasien (`name_real`).
- `:date_birth` diisi tanggal lahir pasien dengan format `YYYY-MM-DD` (contoh: `1985-05-01`).

## Mengambil no. RM pasien

Query ini dipakai untuk menampilkan daftar no. RM pasien sesuai nama dan tanggal lahir yang dicari:

```sql
SELECT DISTINCT pid
FROM public.person
WHERE pid >= 0
  AND name_real = :name
  AND date_birth = :date_birth::date
ORDER BY pid;
```

## Query eksplorasi awal

```sql
select pid, old_rm, name_real, date_birth from public.person limit 20;

select column_name, data_type from information_schema.columns where table_schema = 'public' and table_name = 'person';
```
