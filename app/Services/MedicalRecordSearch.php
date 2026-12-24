<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MedicalRecordSearch
{
    private const PERSON_TABLE = 'public.person';

    private const DEPARTMENT_TABLE = 'public.department';

    private const BOOKING_TABLE = 'public.perjanjian';

    private const SUGGESTION_LIMIT = 20;

    /**
     * Find distinct patient names born on the given date whose `name_real` partially matches the search term.
     *
     * @return Collection<int, string>
     */
    public function suggestNames(string $search, string $dateOfBirth, int $limit = self::SUGGESTION_LIMIT): Collection
    {
        $query = DB::connection()
            ->table(self::PERSON_TABLE)
            ->select('name_real')
            ->whereNotNull('name_real')
            ->where('name_real', '<>', '')
            ->whereDate('date_birth', $dateOfBirth)
            ->distinct()
            ->orderBy('name_real')
            ->limit($limit);

        $search = trim($search);

        if ($search !== '') {
            $this->whereNameContains($query, $search);
        }

        return $query->pluck('name_real');
    }

    /**
     * Find distinct patient pids whose `name_real` and `date_birth` match the given identity.
     *
     * @return Collection<int, mixed>
     */
    public function findPatientIdsByNameAndBirthDate(string $name, string $dateOfBirth): Collection
    {
        return DB::connection()
            ->table(self::PERSON_TABLE)
            ->select('pid')
            ->where('name_real', $name)
            ->whereDate('date_birth', $dateOfBirth)
            ->distinct()
            ->orderBy('pid')
            ->pluck('pid');
    }

    /**
     * Find appointment bookings for a patient identified by name and birth date.
     *
     * A booking matches when the booking record itself carries the same name and birth
     * date, or when its `pid` belongs to a person with that name and birth date.
     *
     * @return Collection<int, object{peid: mixed, kode_booking: ?string, tgl_janji: mixed, poli: ?string, doctor_name: ?string}>
     */
    public function findBookingsByPatient(string $name, string $dateOfBirth): Collection
    {
        return DB::connection()
            ->table(self::BOOKING_TABLE.' as booking')
            ->select([
                'booking.peid',
                'booking.kode_booking',
                'booking.tgl_janji',
                'department.name_formal as poli',
                'doctor.name_real as doctor_name',
            ])
            ->leftJoin(self::DEPARTMENT_TABLE.' as department', 'department.did', '=', 'booking.did')
            ->leftJoin(self::PERSON_TABLE.' as doctor', 'doctor.pid', '=', 'booking.doctor_id')
            ->where(function (Builder $query) use ($name, $dateOfBirth) {
                $query->where(function (Builder $query) use ($name, $dateOfBirth) {
                    $query->where('booking.nama', $name)
                        ->whereDate('booking.date_birth', $dateOfBirth);
                })->orWhereIn('booking.pid', function (Builder $query) use ($name, $dateOfBirth) {
                    $query->select('pid')
                        ->from(self::PERSON_TABLE)
                        ->where('name_real', $name)
                        ->whereDate('date_birth', $dateOfBirth);
                });
            })
            ->orderByDesc('booking.tgl_janji')
            ->orderByDesc('booking.peid')
            ->get();
    }

    private function whereNameContains(Builder $query, string $search): void
    {
        $escapedSearch = addcslashes(mb_strtolower($search), '\\%_');

        $query->whereRaw("LOWER(name_real) LIKE ? ESCAPE '\\'", ['%'.$escapedSearch.'%']);
    }
}
