
<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookSearchController;
use App\Http\Controllers\Api\LibraryBookController;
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

Route::get('/books/search', BookSearchController::class)->name('books.search');

// Endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });

    Route::get('/library', [LibraryBookController::class, 'index'])->name('library.index');
    Route::post('/library', [LibraryBookController::class, 'store'])->name('library.store');
    Route::get('/library/{libraryBook}', [LibraryBookController::class, 'show'])
        ->whereNumber('libraryBook')
        ->name('library.show');
    Route::match(['put', 'patch'], '/library/{libraryBook}', [LibraryBookController::class, 'update'])
        ->whereNumber('libraryBook')
        ->name('library.update');
    Route::delete('/library/{libraryBook}', [LibraryBookController::class, 'destroy'])
        ->whereNumber('libraryBook')
        ->name('library.destroy');
});
