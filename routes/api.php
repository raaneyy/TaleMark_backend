<?php

use App\Http\Controllers\ReadingStatisticController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
