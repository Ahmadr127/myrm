<?php

namespace App\Http\Controllers;

use App\Services\MedicalRecordSearch;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class MedicalRecordSearchController extends Controller
{
    public function __construct(private MedicalRecordSearch $medicalRecordSearch) {}

    public function index(Request $request): View
    {
        $name = $request->query('name');
        $name = is_string($name) ? $name : '';

        $dateOfBirth = $request->query('date_birth');
        $dateOfBirth = is_string($dateOfBirth) ? trim($dateOfBirth) : '';

        $searchAttempted = $request->boolean('search') || trim($name) !== '' || $dateOfBirth !== '';

        $patients = collect();
        $hasSearched = false;
        $searchError = null;

        if ($searchAttempted) {
            $validator = Validator::make(
                ['name' => $name, 'date_birth' => $dateOfBirth],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'date_birth' => ['required', 'date_format:Y-m-d'],
                ],
                [
                    'name.required' => 'Nama pasien wajib dipilih.',
                    'date_birth.required' => 'Tanggal lahir wajib diisi.',
                    'date_birth.date_format' => 'Format tanggal lahir tidak valid.',
                ],
            );

            if ($validator->fails()) {
                $searchError = implode(' ', $validator->errors()->all());
            } else {
                $hasSearched = true;

                try {
                    $patients = $this->medicalRecordSearch->findByNameAndBirthDate($name, $dateOfBirth);
                } catch (QueryException $exception) {
                    report($exception);
                    $searchError = 'Terjadi kesalahan saat mengakses data pasien. Silakan coba lagi.';
                }
            }
        }

        return view('medical-record-search.index', [
            'name' => $name,
            'dateOfBirth' => $dateOfBirth,
            'patients' => $patients,
            'hasSearched' => $hasSearched,
            'searchError' => $searchError,
            'patientNamesUrl' => route('medical-record-search.patients'),
        ]);
    }

    public function patients(Request $request): JsonResponse
    {
        $validated = $request->validate(
            [
                'q' => ['nullable', 'string', 'max:255'],
                'date_birth' => ['required', 'date_format:Y-m-d'],
            ],
            [
                'q.string' => 'Kata kunci nama pasien tidak valid.',
                'q.max' => 'Kata kunci nama pasien terlalu panjang.',
                'date_birth.required' => 'Tanggal lahir wajib diisi.',
                'date_birth.date_format' => 'Format tanggal lahir tidak valid.',
            ],
        );

        $search = trim($validated['q'] ?? '');

        try {
            $names = $this->medicalRecordSearch->suggestNames($search, $validated['date_birth']);
        } catch (QueryException $exception) {
            report($exception);

            return response()->json(['message' => 'Gagal memuat daftar nama pasien.'], 503);
        }

        return response()->json(['data' => $names->values()]);
    }
}
