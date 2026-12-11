<?php

use App\Http\Controllers\CaseController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CaseController::class, 'create'])->name('home');
Route::post('/cases', [CaseController::class, 'store'])->middleware('throttle:10,1')->name('cases.store');
Route::get('/cases/{case}', [CaseController::class, 'show'])->name('cases.show');
