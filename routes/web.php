<?php

use App\Http\Controllers\MedicalRecordSearchController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/cari-no-rm')
    ->name('home');

Route::get('/cari-no-rm', [MedicalRecordSearchController::class, 'index'])
    ->name('medical-record-search.index');

Route::get('/cari-no-rm/hasil', [MedicalRecordSearchController::class, 'results'])
    ->name('medical-record-search.results');

Route::get('/cari-no-rm/patients', [MedicalRecordSearchController::class, 'patients'])
    ->name('medical-record-search.patients');
