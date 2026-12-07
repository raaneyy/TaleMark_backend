<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\UserBookController;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/hello', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel berhasil terhubung dengan Flutter!',
    ]);
});

// Autentikasi pengguna
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);

// Katalog buku tervalidasi
Route::get('/books', [BookController::class, 'index']);

// Endpoint yang membutuhkan token Sanctum
Route::middleware([
    'auth:sanctum',
    EnsureAccountIsActive::class,
])->group(function () {
    Route::post('/user/change-password', [AuthApiController::class, 'changePassword']);
    Route::get('/user/books', [UserBookController::class, 'index']);
    Route::match(['put', 'patch', 'post'], '/user/books/{buku}/status', [UserBookController::class, 'updateStatus']);
    Route::get('/user/book-submissions', [BookController::class, 'submissions']);
    Route::post('/books/manual', [BookController::class, 'storeManual']);
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });
});
