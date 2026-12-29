<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingTransactionController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\OfficeSpaceController;
use App\Http\Middleware\RequireAdmin;
use App\Http\Middleware\RequireOfficeApiKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1,register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,login');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(RequireOfficeApiKey::class)->group(function () {
    $writes = ['store', 'update', 'destroy'];
    $admin = ['auth:sanctum', RequireAdmin::class];

    Route::get('/city/{city:slug}', [CityController::class, 'show']);
    Route::apiResource('cities', CityController::class)
        ->where(['city' => '[0-9]+'])
        ->middlewareFor($writes, $admin);

    Route::get('/office/{officeSpace:slug}', [OfficeSpaceController::class, 'show']);
    Route::apiResource('offices', OfficeSpaceController::class)
        ->parameters(['offices' => 'officeSpace'])
        ->where(['officeSpace' => '[0-9]+'])
        ->middlewareFor($writes, $admin);

    Route::post('/booking-transaction', [BookingTransactionController::class, 'store']);
    Route::post('/check-booking', [BookingTransactionController::class, 'booking_details']);
});
