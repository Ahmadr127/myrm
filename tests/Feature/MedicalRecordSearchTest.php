<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function () {
    DB::statement("ATTACH DATABASE ':memory:' AS public");
    DB::statement('CREATE TABLE public.person (pid INTEGER PRIMARY KEY, name_real TEXT, name_family TEXT, date_birth DATE, old_rm TEXT)');
    DB::statement('CREATE TABLE public.department (did INTEGER PRIMARY KEY, name_short TEXT, name_formal TEXT)');
    DB::statement('CREATE TABLE public.perjanjian (peid INTEGER PRIMARY KEY, pid INTEGER, nama TEXT, date_birth DATE, tgl_janji DATETIME, did INTEGER, doctor_id INTEGER, dsid INTEGER, kode_booking TEXT)');
    DB::statement('CREATE TABLE public.perjanjian_for_backup (peid INTEGER PRIMARY KEY, pid INTEGER, nama TEXT, date_birth DATE, tgl_janji DATETIME, did INTEGER, doctor_id INTEGER, dsid INTEGER, kode_booking TEXT, delete_note TEXT)');
});

function insertPatientRecord(int $pid, string $nameReal, string $dateBirth, string $oldRm, ?string $nameFamily = null): void
{
    DB::table('public.person')->insert([
        'pid' => $pid,
        'name_real' => $nameReal,
        'name_family' => $nameFamily,
        'date_birth' => $dateBirth,
        'old_rm' => $oldRm,
    ]);
}

function insertDepartmentRecord(int $did, string $nameFormal, ?string $nameShort = null): void
{
    DB::table('public.department')->insert([
        'did' => $did,
        'name_short' => $nameShort ?? $nameFormal,
        'name_formal' => $nameFormal,
    ]);
}

function bookingDateTime(int $daysFromToday, string $time = '08:20:00'): string
{
    return now()->addDays($daysFromToday)->toDateString().' '.$time;
}

/**
 * @param  array<string, mixed>  $overrides
 */
function insertBookingRecord(array $overrides = []): void
{
    DB::table('public.perjanjian')->insert(array_merge([
        'peid' => 1,
        'pid' => 101,
        'nama' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
        'tgl_janji' => bookingDateTime(7),
        'did' => 10,
        'doctor_id' => -478,
        'dsid' => 725,
        'kode_booking' => '26M12ZNYA',
    ], $overrides));
}

function insertBackupBookingRecord(array $overrides = []): void
{
    DB::table('public.perjanjian_for_backup')->insert(array_merge([
        'peid' => 1,
        'pid' => 101,
        'nama' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
        'tgl_janji' => bookingDateTime(0),
        'did' => 10,
        'doctor_id' => -478,
        'dsid' => 725,
        'kode_booking' => '26M12ZNYA',
        'delete_note' => 'registered',
    ], $overrides));
}

function seedBookingLookups(): void
{
    insertDepartmentRecord(10, 'POLI ANAK', 'KLINIK ANAK');
    insertPatientRecord(-478, 'Agus Darajat, dr., Sp.A', '1980-01-01', '-');
}

it('redirects the root url to the cari-no-rm index', function () {
    $this->get('/')
        ->assertRedirect(route('medical-record-search.index'));

    $this->get('/')
        ->assertRedirect('/cari-no-rm');
});

it('renders the verification form at the cari-no-rm index', function () {
    $this->get(route('medical-record-search.index'))
        ->assertOk()
        ->assertSee('Verifikasi Data')
        ->assertSee('Nama Pasien')
        ->assertSee('Tanggal Lahir')
        ->assertSee('images/azra-logo.png', false)
        ->assertSee('role="combobox"', false)
        ->assertSee('type="date"', false)
        ->assertSee('name="date_birth"', false)
        ->assertSee('name="name"', false)
        ->assertSee('Cari Data')
        ->assertSee('Masukkan tanggal lahir terlebih dahulu untuk mencari nama pasien.')
        ->assertSee('action="'.route('medical-record-search.results').'"', false)
        ->assertSeeInOrder(['for="date-birth"', 'for="patient-name"', 'type="submit"'], false)
        ->assertDontSee('data-reset-filter', false);
});

it('shows an icon-only reset filter button when the form has filter values', function () {
    $this->get(route('medical-record-search.index', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('data-reset-filter', false)
        ->assertSee('aria-label="Reset filter"', false)
        ->assertDontSee('>Reset<', false);
});

it('shows booking details from the perjanjian table on the separate results page', function () {
    seedBookingLookups();
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001', 'KeluargaBudi');
    $bookingDateTime = bookingDateTime(7);
    insertBookingRecord([
        'peid' => 1001,
        'kode_booking' => '26M12ZNYA',
        'tgl_janji' => $bookingDateTime,
    ]);

    $response = $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Hasil Pencarian')
        ->assertSee('No Booking')
        ->assertSee('Dokter')
        ->assertSee('Poli')
        ->assertSee('Waktu Booking')
        ->assertSeeInOrder([
            'Nama Pasien',
            'Budi Santoso',
            'Tanggal Lahir',
            '17-05-1990',
            'no. RM',
            '101',
            'No Booking',
            '26M12ZNYA',
            'Agus Darajat, dr., Sp.A',
            'POLI ANAK',
            Carbon::parse($bookingDateTime)->format('d-m-Y H:i'),
        ])
        ->assertSee('data-peid="1001"', false)
        ->assertDontSee('<th scope="col" class="px-3 py-2.5 font-semibold">no. RM</th>', false)
        ->assertDontSee('No. RM')
        ->assertDontSee('RM-0001')
        ->assertDontSee('KeluargaBudi');

    expect(substr_count($response->getContent(), 'no. RM'))->toBe(1);
});

it('lists the latest booking first for the patient', function () {
    seedBookingLookups();
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertBookingRecord([
        'peid' => 1,
        'kode_booking' => '26A01AAAA',
        'tgl_janji' => bookingDateTime(7),
    ]);
    insertBookingRecord([
        'peid' => 2,
        'kode_booking' => '26B02BBBB',
        'tgl_janji' => bookingDateTime(14, '10:30:00'),
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('2 data ditemukan')
        ->assertSeeInOrder(['26B02BBBB', '26A01AAAA']);
});

it('only shows bookings that have not been used and have not expired', function () {
    seedBookingLookups();
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertBookingRecord([
        'peid' => 1,
        'kode_booking' => 'BOOK-EXPIRED',
        'tgl_janji' => bookingDateTime(-1),
    ]);
    insertBookingRecord([
        'peid' => 2,
        'kode_booking' => 'BOOK-TODAY',
        'tgl_janji' => bookingDateTime(0),
    ]);
    insertBookingRecord([
        'peid' => 3,
        'kode_booking' => 'BOOK-UPCOMING',
        'tgl_janji' => bookingDateTime(7),
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('2 data ditemukan')
        ->assertSeeInOrder(['BOOK-UPCOMING', 'BOOK-TODAY'])
        ->assertDontSee('BOOK-EXPIRED');
});

it('shows today and upcoming registered bookings from the backup table but not past or cancelled ones', function () {
    seedBookingLookups();
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertBackupBookingRecord([
        'peid' => 11,
        'kode_booking' => 'BOOK-REGISTERED-TODAY',
        'tgl_janji' => bookingDateTime(0, '14:18:00'),
        'delete_note' => 'registered',
    ]);
    insertBackupBookingRecord([
        'peid' => 12,
        'kode_booking' => 'BOOK-REGISTERED-UPCOMING',
        'tgl_janji' => bookingDateTime(3),
        'delete_note' => 'registered',
    ]);
    insertBackupBookingRecord([
        'peid' => 13,
        'kode_booking' => 'BOOK-REGISTERED-PAST',
        'tgl_janji' => bookingDateTime(-1),
        'delete_note' => 'registered',
    ]);
    insertBackupBookingRecord([
        'peid' => 14,
        'kode_booking' => 'BOOK-CANCELLED-TODAY',
        'tgl_janji' => bookingDateTime(0),
        'delete_note' => 'batal',
    ]);
    insertBookingRecord([
        'peid' => 15,
        'kode_booking' => 'BOOK-ACTIVE-UPCOMING',
        'tgl_janji' => bookingDateTime(1),
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('3 data ditemukan')
        ->assertSeeInOrder([
            'BOOK-REGISTERED-UPCOMING',
            'BOOK-ACTIVE-UPCOMING',
            'BOOK-REGISTERED-TODAY',
        ])
        ->assertDontSee('BOOK-REGISTERED-PAST')
        ->assertDontSee('BOOK-CANCELLED-TODAY');
});

it('uses the birth date to distinguish patients with the same name', function (string $dateOfBirth, int $expectedPid, int $otherPid, string $expectedCode, string $otherCode) {
    seedBookingLookups();
    insertPatientRecord(7201, 'Siti Aminah', '1985-03-02', 'RM-A');
    insertPatientRecord(7202, 'Siti Aminah', '1992-11-21', 'RM-B');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 7201,
        'nama' => 'Siti Aminah',
        'date_birth' => '1985-03-02',
        'kode_booking' => 'BOOK-AAA',
    ]);
    insertBookingRecord([
        'peid' => 2,
        'pid' => 7202,
        'nama' => 'Siti Aminah',
        'date_birth' => '1992-11-21',
        'kode_booking' => 'BOOK-BBB',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Siti Aminah',
        'date_birth' => $dateOfBirth,
    ]))
        ->assertOk()
        ->assertSee('1 data ditemukan')
        ->assertSee($expectedCode)
        ->assertDontSee($otherCode)
        ->assertSeeText((string) $expectedPid)
        ->assertDontSeeText((string) $otherPid)
        ->assertDontSee('RM-A')
        ->assertDontSee('RM-B');
})->with([
    'first birth date' => ['1985-03-02', 7201, 7202, 'BOOK-AAA', 'BOOK-BBB'],
    'second birth date' => ['1992-11-21', 7202, 7201, 'BOOK-BBB', 'BOOK-AAA'],
]);

it('finds bookings linked by pid to a person with the searched identity', function () {
    seedBookingLookups();
    insertPatientRecord(64761, 'Wiwiek Sri Budiastuti', '1944-04-21', 'RM-1');
    insertPatientRecord(900, 'Orang Lain', '1980-01-01', 'RM-2');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 64761,
        'nama' => 'W Sri Budiastuti',
        'date_birth' => '1944-04-21',
        'kode_booking' => 'BOOK-WIWIEK',
    ]);
    insertBookingRecord([
        'peid' => 2,
        'pid' => 900,
        'nama' => 'Orang Lain',
        'date_birth' => '1980-01-01',
        'kode_booking' => 'BOOK-OTHER',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Wiwiek Sri Budiastuti',
        'date_birth' => '1944-04-21',
    ]))
        ->assertOk()
        ->assertSee('1 data ditemukan')
        ->assertSee('BOOK-WIWIEK')
        ->assertSeeText('64761')
        ->assertDontSee('BOOK-OTHER');
});

it('displays the patient pid from the person table instead of the booking pid', function () {
    seedBookingLookups();
    insertPatientRecord(555, 'Rizka', '1999-05-03', 'RM-1');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 0,
        'nama' => 'Rizka',
        'date_birth' => '1999-05-03',
        'kode_booking' => 'BOOK-NEW',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Rizka',
        'date_birth' => '1999-05-03',
    ]))
        ->assertOk()
        ->assertSeeInOrder(['Rizka', 'Tanggal Lahir', '03-05-1999', 'no. RM', '555'])
        ->assertSee('BOOK-NEW')
        ->assertViewHas('patientIds', fn ($patientIds) => $patientIds->map(fn ($id) => (int) $id)->all() === [555]);
});

it('displays every matching pid from the person table', function () {
    seedBookingLookups();
    insertPatientRecord(8393, 'Ir. H. Muhammad Hidayat A., Tn', '1960-12-19', 'RM-1');
    insertPatientRecord(20210, 'Ir. H. Muhammad Hidayat A., Tn', '1960-12-19', 'RM-2');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 8393,
        'nama' => 'Ir. H. Muhammad Hidayat A., Tn',
        'date_birth' => '1960-12-19',
        'kode_booking' => 'BOOK-HIDAYAT',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Ir. H. Muhammad Hidayat A., Tn',
        'date_birth' => '1960-12-19',
    ]))
        ->assertOk()
        ->assertSeeInOrder(['no. RM', '8393', '20210'])
        ->assertSee('BOOK-HIDAYAT');
});

it('excludes negative patient pids from suggestions and medical record numbers', function () {
    seedBookingLookups();
    insertPatientRecord(-756, 'Budi Santoso', '1990-05-17', '-');
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertPatientRecord(-900, 'Dokter Staf', '1980-01-01', '-');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 101,
        'kode_booking' => 'BOOK-BUDI',
        'tgl_janji' => bookingDateTime(7),
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSeeInOrder(['no. RM', '101'])
        ->assertSee('BOOK-BUDI')
        ->assertViewHas('patientIds', fn ($patientIds) => $patientIds->map(fn ($id) => (int) $id)->all() === [101]);

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => ['Budi Santoso']]);

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'dokter',
        'date_birth' => '1980-01-01',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => []]);
});

it('excludes bookings whose pid is negative', function () {
    seedBookingLookups();
    insertPatientRecord(-756, 'Budi Santoso', '1990-05-17', '-');
    insertBookingRecord([
        'peid' => 1,
        'pid' => -756,
        'nama' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
        'kode_booking' => 'BOOK-NEGATIVE-PID',
        'tgl_janji' => bookingDateTime(7),
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data booking tidak ditemukan.')
        ->assertDontSee('BOOK-NEGATIVE-PID')
        ->assertViewHas('bookings', fn ($bookings) => $bookings->isEmpty());
});

it('finds a booking entered under the same name and birth date without a medical record number', function () {
    seedBookingLookups();
    insertBookingRecord([
        'peid' => 1,
        'pid' => 0,
        'nama' => 'Rizka',
        'date_birth' => '1999-05-03',
        'kode_booking' => 'BOOK-NEW',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Rizka',
        'date_birth' => '1999-05-03',
    ]))
        ->assertOk()
        ->assertSee('1 data ditemukan')
        ->assertSee('BOOK-NEW');
});

it('shows placeholders when booking details are missing', function () {
    seedBookingLookups();
    insertBookingRecord([
        'peid' => 1,
        'kode_booking' => null,
        'did' => 999,
        'doctor_id' => 999,
    ]);

    $response = $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('1 data ditemukan');

    $bookings = $response->viewData('bookings');

    expect($bookings)->toHaveCount(1)
        ->and($bookings->first()->kode_booking)->toBeNull()
        ->and($bookings->first()->doctor_name)->toBeNull()
        ->and($bookings->first()->poli)->toBeNull();
});

it('shows a not found message when no booking matches the name and birth date', function () {
    seedBookingLookups();
    insertPatientRecord(301, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 301,
        'nama' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
        'kode_booking' => 'BOOK-BUDI',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1991-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data booking tidak ditemukan.')
        ->assertDontSee('BOOK-BUDI')
        ->assertDontSee('RM-0001');
});

it('does not match bookings by patient name_family', function () {
    seedBookingLookups();
    insertPatientRecord(302, 'Siti Aminah', '1990-05-17', 'RM-0002', 'Budi Santoso');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 302,
        'nama' => 'Siti Aminah',
        'date_birth' => '1990-05-17',
        'kode_booking' => 'BOOK-SITI',
    ]);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data booking tidak ditemukan.')
        ->assertDontSee('BOOK-SITI')
        ->assertDontSee('RM-0002');
});

it('requires a patient name and birth date when searching', function () {
    $this->get(route('medical-record-search.results'))
        ->assertOk()
        ->assertSee('Nama pasien wajib dipilih.')
        ->assertSee('Tanggal lahir wajib diisi.')
        ->assertDontSee('Data booking tidak ditemukan.');
});

it('rejects an invalid birth date format', function () {
    seedBookingLookups();
    insertBookingRecord(['kode_booking' => 'BOOK-BUDI']);

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '17-05-1990',
    ]))
        ->assertOk()
        ->assertSee('Format tanggal lahir tidak valid.')
        ->assertDontSee('BOOK-BUDI');
});

it('escapes the submitted patient name when rendering the results page', function () {
    seedBookingLookups();
    $payload = '<script>alert(1)</script>';

    $this->get(route('medical-record-search.results', [
        'name' => $payload,
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data booking tidak ditemukan.')
        ->assertSee(e($payload), false)
        ->assertDontSee($payload, false);
});

it('does not treat the submitted patient name as sql', function () {
    seedBookingLookups();
    insertBookingRecord(['kode_booking' => 'BOOK-BUDI']);

    $this->get(route('medical-record-search.results', [
        'name' => "Budi Santoso' OR '1'='1",
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data booking tidak ditemukan.')
        ->assertDontSee('BOOK-BUDI');
});

it('returns distinct patient names born on the given date that partially match name_real', function () {
    insertPatientRecord(401, 'Budi Santoso', '1990-05-17', 'RM-1');
    insertPatientRecord(402, 'Budi Santoso', '1995-01-10', 'RM-2');
    insertPatientRecord(403, 'Budi Hartono', '1990-05-17', 'RM-3');
    insertPatientRecord(404, 'Siti Aminah', '1990-05-17', 'RM-4', 'Budi');
    insertPatientRecord(405, 'Budi Santoso', '1990-05-17', 'RM-5');

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => ['Budi Hartono', 'Budi Santoso']]);

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => ['Budi Santoso']]);

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '1995-01-10',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => ['Budi Santoso']]);
});

it('lists patient names born on the given date when no name keyword is provided', function () {
    insertPatientRecord(411, 'Budi Santoso', '1990-05-17', 'RM-11');
    insertPatientRecord(412, 'Ani Lestari', '1990-05-17', 'RM-12');
    insertPatientRecord(413, 'Cici Amelia', '1990-05-18', 'RM-13');

    $this->getJson(route('medical-record-search.patients', ['date_birth' => '1990-05-17']))
        ->assertOk()
        ->assertExactJson(['data' => ['Ani Lestari', 'Budi Santoso']]);
});

it('requires a valid birth date when loading patient name suggestions', function () {
    $this->getJson(route('medical-record-search.patients', ['q' => 'budi']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date_birth');

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '17-05-1990',
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('date_birth');
});

it('treats wildcard characters in patient name searches literally', function (string $query) {
    insertPatientRecord(406, 'Budi Santoso', '1990-05-17', 'RM-6');

    $this->getJson(route('medical-record-search.patients', [
        'q' => $query,
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => []]);
})->with([
    'percent sign' => '%',
    'underscore' => '_',
]);

it('limits patient name suggestions to twenty results', function () {
    $rows = [];

    for ($index = 1; $index <= 25; $index++) {
        $rows[] = [
            'pid' => $index,
            'name_real' => sprintf('Pasien %02d', $index),
            'name_family' => null,
            'date_birth' => '1990-01-01',
            'old_rm' => 'RM-'.$index,
        ];
    }

    DB::table('public.person')->insert($rows);

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'pasien',
        'date_birth' => '1990-01-01',
    ]))
        ->assertOk()
        ->assertJsonCount(20, 'data');
});

it('only runs select queries while searching for patients and bookings', function () {
    seedBookingLookups();
    insertPatientRecord(501, 'Budi Santoso', '1990-05-17', 'RM-0001');
    insertBookingRecord([
        'peid' => 1,
        'pid' => 501,
        'kode_booking' => 'BOOK-501',
    ]);

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('BOOK-501')
        ->assertSeeText('501');

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertExactJson(['data' => ['Budi Santoso']]);

    expect($queries)->not->toBeEmpty();

    foreach ($queries as $sql) {
        expect($sql)->toMatch('/^\s*select\b/i');
    }
});

it('shows an error message when booking data cannot be retrieved', function () {
    Exceptions::fake();
    DB::statement('DROP TABLE public.perjanjian');

    $this->get(route('medical-record-search.results', [
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Terjadi kesalahan saat mengakses data booking. Silakan coba lagi.')
        ->assertDontSee('Data booking tidak ditemukan.');

    Exceptions::assertReported(QueryException::class);
});

it('returns 503 when patient name suggestions cannot be loaded', function () {
    Exceptions::fake();
    DB::statement('DROP TABLE public.person');

    $this->getJson(route('medical-record-search.patients', [
        'q' => 'budi',
        'date_birth' => '1990-05-17',
    ]))
        ->assertServiceUnavailable()
        ->assertExactJson(['message' => 'Gagal memuat daftar nama pasien.']);

    Exceptions::assertReported(QueryException::class);
});
