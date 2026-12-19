<?php

use App\Http\Controllers\PetController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pet');

Route::get('/pet', [PetController::class, 'show']);
Route::post('/pet/{action}', [PetController::class, 'act'])
    ->whereIn('action', ['feed', 'play', 'clean', 'yes', 'no']);
