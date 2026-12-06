<?php

use App\Http\Controllers\Api\AuthApiController;
// use App\Http\Controllers\Api\BookController;
///use App\Http\Controllers\Api\LibraryController;
use App\Http\Controllers\ReadingStatisticController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RecommendationController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Statistik Membaca (TaleMark API)
|--------------------------------------------------------------------------
| Mengambil ringkasan mingguan, bulanan, dan streak membaca pengguna.
| Rute utama menggunakan autentikasi Sanctum Bearer Token.
*/
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reading-statistics', [ReadingStatisticController::class, 'index'])
        ->name('api.reading-statistics');
});

// Autentikasi pengguna
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);

// Endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::post('/ubah-kata-sandi', [AuthApiController::class, 'changePassword']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });

    // Katalog & penambahan buku manual
    // Route::apiResource('books', BookController::class);

    // Pengelolaan status baca buku (library)
    // Route::get('/library/summary', [LibraryController::class, 'summary']);
    // Route::apiResource('library', LibraryController::class);
    Route::get('/recommendations', [RecommendationController::class, 'index']);
});
