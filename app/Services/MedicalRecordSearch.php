<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MedicalRecordSearch
{
    private const TABLE = 'public.person';

    private const SUGGESTION_LIMIT = 20;

    /**
     * Find distinct patient names born on the given date whose `name_real` partially matches the search term.
     *
     * @return Collection<int, string>
     */
    public function suggestNames(string $search, string $dateOfBirth, int $limit = self::SUGGESTION_LIMIT): Collection
    {
        $query = DB::connection()
            ->table(self::TABLE)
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
     * Find patients whose `name_real` and `date_birth` match the given identity.
     *
     * @return Collection<int, object{pid: mixed, name_real: string, date_birth: mixed}>
     */
    public function findByNameAndBirthDate(string $name, string $dateOfBirth): Collection
    {
        return DB::connection()
            ->table(self::TABLE)
            ->select(['pid', 'name_real', 'date_birth'])
            ->where('name_real', $name)
            ->whereDate('date_birth', $dateOfBirth)
            ->orderBy('name_real')
            ->orderBy('pid')
            ->get();
    }

    private function whereNameContains(Builder $query, string $search): void
    {
        $escapedSearch = addcslashes(mb_strtolower($search), '\\%_');

        $query->whereRaw("LOWER(name_real) LIKE ? ESCAPE '\\'", ['%'.$escapedSearch.'%']);
    }
}
