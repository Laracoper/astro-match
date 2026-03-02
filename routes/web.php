<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\AstroController;


Route::get('/', [AstroController::class, 'index']);
// Добавь эти строки, если их нет:
Route::post('/api/order', [AstroController::class, 'createOrder']);
Route::get('/api/check/{orderId}', [AstroController::class, 'checkPayment']);

