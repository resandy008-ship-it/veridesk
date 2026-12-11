<?php

use App\Http\Controllers\CaseController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CaseController::class, 'create'])->name('home');
Route::post('/cases', [CaseController::class, 'store'])->middleware('throttle:10,1')->name('cases.store');
Route::post('/samples/{key}', [CaseController::class, 'sample'])->middleware('throttle:10,1')->name('samples.run');
Route::view('/evaluation', 'evaluation.index')->name('evaluation');
Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');
Route::get('/cases/{case}/documents/{document}', [CaseController::class, 'document'])->name('documents.show');
