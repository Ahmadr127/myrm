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

    private const BACKUP_BOOKING_TABLE = 'public.perjanjian_for_backup';

    private const SUGGESTION_LIMIT = 20;

    public function suggestNames(string $search, string $dateOfBirth, int $limit = self::SUGGESTION_LIMIT): Collection
    {
        $query = DB::connection()
            ->table(self::PERSON_TABLE)
            ->select('name_real')
            ->where('pid', '>=', 0)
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

    public function findPatientIdsByNameAndBirthDate(string $name, string $dateOfBirth): Collection
    {
        return DB::connection()
            ->table(self::PERSON_TABLE)
            ->select('pid')
            ->where('pid', '>=', 0)
            ->where('name_real', $name)
            ->whereDate('date_birth', $dateOfBirth)
            ->distinct()
            ->orderBy('pid')
            ->pluck('pid');
    }

    public function findBookingsByPatient(string $name, string $dateOfBirth): Collection
    {
        $activeBookings = $this->bookingDetailsQuery(self::BOOKING_TABLE, $name, $dateOfBirth)
            ->whereRaw('booking.tgl_janji >= CURRENT_DATE');

        $registeredBookings = $this->bookingDetailsQuery(self::BACKUP_BOOKING_TABLE, $name, $dateOfBirth)
            ->whereRaw("LOWER(COALESCE(booking.delete_note, '')) = 'registered'")
            ->whereRaw('booking.tgl_janji >= CURRENT_DATE');

        return $activeBookings
            ->unionAll($registeredBookings)
            ->orderByDesc('tgl_janji')
            ->orderByDesc('peid')
            ->get();
    }

    private function bookingDetailsQuery(string $table, string $name, string $dateOfBirth): Builder
    {
        return DB::connection()
            ->table($table.' as booking')
            ->select([
                'booking.peid',
                'booking.kode_booking',
                'booking.tgl_janji',
                'department.name_formal as poli',
                'doctor.name_real as doctor_name',
            ])
            ->leftJoin(self::DEPARTMENT_TABLE.' as department', 'department.did', '=', 'booking.did')
            ->leftJoin(self::PERSON_TABLE.' as doctor', 'doctor.pid', '=', 'booking.doctor_id')
            ->where('booking.pid', '>=', 0)
            ->where(function (Builder $query) use ($name, $dateOfBirth) {
                $query->where(function (Builder $query) use ($name, $dateOfBirth) {
                    $query->where('booking.nama', $name)
                        ->whereDate('booking.date_birth', $dateOfBirth);
                })->orWhereIn('booking.pid', function (Builder $query) use ($name, $dateOfBirth) {
                    $query->select('pid')
                        ->from(self::PERSON_TABLE)
                        ->where('pid', '>=', 0)
                        ->where('name_real', $name)
                        ->whereDate('date_birth', $dateOfBirth);
                });
            });
    }

    private function whereNameContains(Builder $query, string $search): void
    {
        $escapedSearch = addcslashes(mb_strtolower($search), '\\%_');

        $query->whereRaw("LOWER(name_real) LIKE ? ESCAPE '\\'", ['%'.$escapedSearch.'%']);
    }
}
