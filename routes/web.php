<?php

use App\Http\Controllers\MedicalRecordSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MedicalRecordSearchController::class, 'index'])
    ->name('home');

Route::redirect('/cari-no-rm', '/', 301)
    ->name('medical-record-search.legacy');

Route::get('/cari-no-rm/patients', [MedicalRecordSearchController::class, 'patients'])
    ->name('medical-record-search.patients');
