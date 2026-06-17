<?php

use App\Http\Controllers\Contracts\AnalyzeContractController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Studio')->name('home');
Route::post('/analyze', AnalyzeContractController::class)->name('contracts.analyze');
