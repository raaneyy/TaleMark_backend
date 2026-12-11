<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\FavoriteApiController;
use App\Http\Controllers\Api\PostApiController;

Route::get('/hello', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel berhasil terhubung dengan Flutter!'
    ]);
});

//autentikasi pengguna
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);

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
    //buku favorit pengguna
    Route::get('/favorites', [FavoriteApiController::class, 'index']);
    Route::post('/favorites/toggle', [FavoriteApiController::class, 'toggle']);
    //simpan & hapus ulasan
    Route::post('/books/{idBuku}/reviews', [ReviewApiController::class, 'store']);
    Route::delete('/reviews/{idReview}', [ReviewApiController::class, 'destroy']);
    // mengelola postinga di feed
    Route::get('/posts', [PostApiController::class, 'index']);
    Route::post('/posts', [PostApiController::class, 'store']);
    Route::put('/posts/{idPost}', [PostApiController::class, 'update']);
    Route::delete('/posts/{idPost}', [PostApiController::class, 'destroy']);
});
