<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\BookSearchController;
use App\Http\Controllers\Api\LibraryBookController;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ReadingStatisticController;
use App\Http\Controllers\RoleAuditController;
use App\Http\Controllers\UnauthorizedAuditController;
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
    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });

    // Statistik membaca
    Route::get('/reading-statistics', [ReadingStatisticController::class, 'index'])
        ->name('api.reading-statistics');

    // Library pengguna
    Route::apiResource('library-books', LibraryBookController::class)
        ->parameters(['library-books' => 'libraryBook']);
});

// Audit DML library untuk Praktikum Tim (Nomor 3)
Route::post('/audit-library', [LibraryController::class, 'store']);
Route::put('/audit-library/{id}', [LibraryController::class, 'update']);
Route::delete('/audit-library/{id}', [LibraryController::class, 'destroy']);

// Audit perubahan role untuk Praktikum Tim (Nomor 4)
Route::post('/audit-role-change', [RoleAuditController::class, 'store']);

// Audit unauthorized action untuk Praktikum Tim (Nomor 5)
Route::delete('/audit-restricted/users/{targetId}', [UnauthorizedAuditController::class, 'restrictedAction']);

// API admin: kelola buku
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::apiResource('buku', \App\Http\Controllers\Api\AdminBukuApiController::class);
});
