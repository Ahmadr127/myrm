<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;

beforeEach(function () {
    DB::statement("ATTACH DATABASE ':memory:' AS public");
    DB::statement('CREATE TABLE public.person (pid INTEGER PRIMARY KEY, name_real TEXT, name_family TEXT, date_birth DATE, old_rm TEXT)');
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

it('renders the verification form at the root url', function () {
    $this->get(route('home'))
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
        ->assertSee('action="'.route('home').'"', false)
        ->assertSeeInOrder(['for="date-birth"', 'for="patient-name"', 'type="submit"'], false)
        ->assertDontSee('data-reset-filter', false);
});

it('shows an icon-only reset filter button when a search has been submitted', function () {
    $this->get(route('home', ['search' => '1']))
        ->assertOk()
        ->assertSee('data-reset-filter', false)
        ->assertSee('aria-label="Reset filter"', false)
        ->assertDontSee('>Reset<', false);
});

it('redirects the legacy medical record search url to the root page', function () {
    $this->get('/cari-no-rm')
        ->assertRedirect(route('home'));
});

it('finds a patient by name and birth date and displays the pid instead of the old medical record number', function () {
    insertPatientRecord(101, 'Budi Santoso', '1990-05-17', 'RM-0001', 'KeluargaBudi');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Hasil Pencarian')
        ->assertSee('Budi Santoso')
        ->assertSee('17-05-1990')
        ->assertSee('PID')
        ->assertSeeText('101')
        ->assertSee('data-pid="101"', false)
        ->assertDontSee('No. RM')
        ->assertDontSee('RM-0001')
        ->assertDontSee('KeluargaBudi');
});

it('uses the birth date to distinguish patients with the same name', function (string $dateOfBirth, int $expectedPid, int $otherPid) {
    insertPatientRecord(201, 'Siti Aminah', '1985-03-02', 'RM-A');
    insertPatientRecord(202, 'Siti Aminah', '1992-11-21', 'RM-B');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Siti Aminah',
        'date_birth' => $dateOfBirth,
    ]))
        ->assertOk()
        ->assertSee('1 data ditemukan')
        ->assertSeeText((string) $expectedPid)
        ->assertDontSeeText((string) $otherPid)
        ->assertDontSee('RM-A')
        ->assertDontSee('RM-B');
})->with([
    'first birth date' => ['1985-03-02', 201, 202],
    'second birth date' => ['1992-11-21', 202, 201],
]);

it('shows a not found message when no patient matches the name and birth date', function () {
    insertPatientRecord(301, 'Budi Santoso', '1990-05-17', 'RM-0001');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '1991-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data pasien tidak ditemukan.')
        ->assertDontSee('RM-0001');
});

it('does not match patients by name_family', function () {
    insertPatientRecord(302, 'Siti Aminah', '1990-05-17', 'RM-0002', 'Budi Santoso');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data pasien tidak ditemukan.')
        ->assertDontSee('RM-0002');
});

it('requires a patient name and birth date when searching', function () {
    $this->get(route('home', ['search' => '1']))
        ->assertOk()
        ->assertSee('Nama pasien wajib dipilih.')
        ->assertSee('Tanggal lahir wajib diisi.')
        ->assertDontSee('Data pasien tidak ditemukan.');
});

it('rejects an invalid birth date format', function () {
    insertPatientRecord(303, 'Budi Santoso', '1990-05-17', 'RM-0003');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '17-05-1990',
    ]))
        ->assertOk()
        ->assertSee('Format tanggal lahir tidak valid.')
        ->assertDontSee('RM-0003');
});

it('escapes the submitted patient name when rendering the search page', function () {
    $payload = '<script>alert(1)</script>';

    $this->get(route('home', [
        'search' => '1',
        'name' => $payload,
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data pasien tidak ditemukan.')
        ->assertSee(e($payload), false)
        ->assertDontSee($payload, false);
});

it('does not treat the submitted patient name as sql', function () {
    insertPatientRecord(601, 'Budi Santoso', '1990-05-17', 'RM-0001');

    $this->get(route('home', [
        'search' => '1',
        'name' => "Budi Santoso' OR '1'='1",
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Data pasien tidak ditemukan.')
        ->assertDontSee('RM-0001');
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

it('only runs select queries while searching for patients', function () {
    insertPatientRecord(501, 'Budi Santoso', '1990-05-17', 'RM-0001');

    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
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

it('shows an error message when patient data cannot be retrieved', function () {
    Exceptions::fake();
    DB::statement('DROP TABLE public.person');

    $this->get(route('home', [
        'search' => '1',
        'name' => 'Budi Santoso',
        'date_birth' => '1990-05-17',
    ]))
        ->assertOk()
        ->assertSee('Terjadi kesalahan saat mengakses data pasien. Silakan coba lagi.')
        ->assertDontSee('Data pasien tidak ditemukan.');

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
