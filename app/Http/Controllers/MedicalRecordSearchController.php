<?php

namespace App\Http\Controllers;

use App\Services\MedicalRecordSearch;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class MedicalRecordSearchController extends Controller
{
    public function __construct(private MedicalRecordSearch $medicalRecordSearch) {}

    public function index(Request $request): View
    {
        $name = $request->query('name');
        $name = is_string($name) ? trim($name) : '';

        $dateOfBirth = $request->query('date_birth');
        $dateOfBirth = is_string($dateOfBirth) ? trim($dateOfBirth) : '';

        return view('medical-record-search.index', [
            'name' => $name,
            'dateOfBirth' => $dateOfBirth,
            'hasFilters' => $name !== '' || $dateOfBirth !== '',
            'patientNamesUrl' => route('medical-record-search.patients'),
        ]);
    }

    public function results(Request $request): View
    {
        $name = $request->query('name');
        $name = is_string($name) ? trim($name) : '';

        $dateOfBirth = $request->query('date_birth');
        $dateOfBirth = is_string($dateOfBirth) ? trim($dateOfBirth) : '';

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

        $bookings = collect();
        $patientIds = collect();
        $searchError = null;

        if ($validator->fails()) {
            $searchError = implode(' ', $validator->errors()->all());
        } else {
            try {
                $patientIds = $this->medicalRecordSearch->findPatientIdsByNameAndBirthDate($name, $dateOfBirth);
                $bookings = $this->medicalRecordSearch->findBookingsByPatient($name, $dateOfBirth);
            } catch (QueryException $exception) {
                report($exception);
                $searchError = 'Terjadi kesalahan saat mengakses data booking. Silakan coba lagi.';
            }
        }

        $formattedDateOfBirth = $dateOfBirth === ''
            ? ''
            : (Carbon::canBeCreatedFromFormat($dateOfBirth, 'Y-m-d')
                ? Carbon::createFromFormat('Y-m-d', $dateOfBirth)->format('d-m-Y')
                : $dateOfBirth);

        return view('medical-record-search.results', [
            'name' => $name,
            'dateOfBirth' => $dateOfBirth,
            'formattedDateOfBirth' => $formattedDateOfBirth,
            'patientIds' => $patientIds,
            'bookings' => $bookings,
            'searchError' => $searchError,
            'hasSearched' => $searchError === null,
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
