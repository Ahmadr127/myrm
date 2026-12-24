# myrm

Aplikasi pencarian data booking pasien RS AZRA.

## Query pencarian booking

Query berikut adalah padanan SQL dari `MedicalRecordSearch::findBookingsByPatient()` yang hanya menggunakan tabel `public.perjanjian`:

- Hanya mengambil booking aktif dari `public.perjanjian` (tidak mengambil dari `perjanjian_for_backup`).
- Hanya booking untuk **hari ini dan mendatang** (`tgl_janji >= CURRENT_DATE`).
- Hanya booking dengan `pid >= 0` (PID negatif dikecualikan).
- Booking cocok jika `nama + date_birth` sama dengan input, atau `pid`-nya termasuk PID di `public.person` dengan `name_real + date_birth` yang sama.
- Diurutkan dari jadwal terbaru.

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

Parameter:

- `:name` → nama pasien (`name_real`)
- `:date_birth` → tanggal lahir pasien dengan format `YYYY-MM-DD`

## Query no. RM pasien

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
