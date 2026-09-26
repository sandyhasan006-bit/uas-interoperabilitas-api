<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/buku', [App\Http\Controllers\BukuController::class, 'index']);
Route::get('/buku/{id}', [App\Http\Controllers\BukuController::class, 'show']);
Route::post('/buku', [App\Http\Controllers\BukuController::class, 'store']);
Route::patch('/buku/{id}', [App\Http\Controllers\BukuController::class, 'update']);
Route::delete('/buku/{id}', [App\Http\Controllers\BukuController::class, 'destroy']);
