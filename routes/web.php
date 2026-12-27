<?php

use App\Http\Controllers\EvidenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/admin'));
Route::get('/evidence/{attachment}', [EvidenceController::class, 'show'])->middleware('auth')->name('evidence.show');
Route::get('/archive-evidence/{uuid}/{attachment}', [\App\Http\Controllers\Api\V1\ArchiveController::class, 'attachment'])->middleware('auth')->name('archive-evidence.show');
