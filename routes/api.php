<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookSearchController;
use App\Http\Controllers\Api\LibraryBookController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\Api\UserBookController;
use App\Http\Controllers\ReadingStatisticController;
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

// Katalog: pencarian dan filter
Route::get('/books/search', BookSearchController::class)->name('books.search');
Route::get('/books', [BookApiController::class, 'index']);
Route::get('/books/filters', [BookApiController::class, 'filterOptions']);

// Daftar ulasan
Route::get('/books/{idBuku}/reviews', [ReviewApiController::class, 'index']);

// Wajib token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Statistik membaca
    Route::get('/reading-statistics', [ReadingStatisticController::class, 'index'])
        ->name('api.reading-statistics');

    // Rekomendasi buku
    Route::get('/recommendations', [RecommendationController::class, 'index']);

    // Library pengguna
    Route::apiResource('library-books', LibraryBookController::class)
        ->parameters(['library-books' => 'libraryBook']);
    Route::apiResource('library', LibraryBookController::class)
        ->parameters(['library' => 'libraryBook']);
});

// Endpoint pengguna aktif yang membutuhkan token Sanctum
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
