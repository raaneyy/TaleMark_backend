<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookSearchController;
use App\Http\Controllers\Api\LibraryBookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;

Route::get('/hello', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel berhasil terhubung dengan Flutter!',
    ]);
});

//autentikasi pengguna
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);

Route::get('/books/search', BookSearchController::class)->name('books.search');

//daftar buku & Filter buku (Genre, Negara, Tahun)
Route::get('/books', [BookApiController::class, 'index']);
Route::get('/books/filters', [BookApiController::class, 'filterOptions']);
//ulasan & penilaian buku (melihat daftar ulasan)
Route::get('/books/{idBuku}/reviews', [ReviewApiController::class, 'index']);

//endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });
});
