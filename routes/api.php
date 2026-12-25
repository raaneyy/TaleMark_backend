<?php

use App\Http\Controllers\Api\AccountApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BlockApiController;
use App\Http\Controllers\Api\BookApiController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookSearchController;
use App\Http\Controllers\Api\CommentApiController;
use App\Http\Controllers\Api\FavoriteApiController;
use App\Http\Controllers\Api\LibraryBookController;
use App\Http\Controllers\Api\PostApiController;
use App\Http\Controllers\Api\PostInteractionController;
use App\Http\Controllers\Api\ProfileApiController;
use App\Http\Controllers\Api\RecommendationController;
use App\Http\Controllers\Api\ReportApiController;
use App\Http\Controllers\Api\ReviewApiController;
use App\Http\Controllers\Api\UserBookController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ReadingStatisticController;
use App\Http\Controllers\RoleAuditController;
use App\Http\Controllers\UnauthorizedAuditController;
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

// Daftar buku & Filter buku (Genre, Negara, Tahun)
Route::get('/books/search', BookSearchController::class)->name('books.search');
Route::get('/books', [BookApiController::class, 'index']);
Route::get('/books/filters', [BookApiController::class, 'filterOptions']);

// Ulasan & penilaian buku (melihat daftar ulasan)
Route::get('/books/{idBuku}/reviews', [ReviewApiController::class, 'index']);

// Endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    // Rekomendasi buku
    Route::get('/recommendations', [RecommendationController::class, 'index']);

    // Alias library pengguna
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
    Route::get('/recommendations', [RecommendationController::class, 'index']);
    Route::get('/books/trending', [RecommendationController::class, 'trending']);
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

    // Buku favorit pengguna
    Route::get('/favorites', [FavoriteApiController::class, 'index']);
    Route::post('/favorites/toggle', [FavoriteApiController::class, 'toggle']);

    // Simpan & hapus ulasan
    Route::post('/books/{idBuku}/reviews', [ReviewApiController::class, 'store']);
    Route::delete('/reviews/{idReview}', [ReviewApiController::class, 'destroy']);

    // Mengelola postingan di feed
    Route::get('/posts', [PostApiController::class, 'index']);
    Route::get('/posts/search', [PostApiController::class, 'search'])
        ->middleware('throttle:30,1');
    Route::get('/posts/my-books', [PostApiController::class, 'myLibraryBooks']);
    Route::get('/posts/catalog-books', [PostApiController::class, 'catalogBooks']);
    Route::post('/posts', [PostApiController::class, 'store']);
    Route::put('/posts/{idPost}', [PostApiController::class, 'update']);
    Route::delete('/posts/{idPost}', [PostApiController::class, 'destroy']);
    Route::post('/posts/{idPost}/save', [PostApiController::class, 'toggleSave'])
        ->whereNumber('idPost');
    Route::get('/saved-posts', [PostApiController::class, 'savedPosts']);
    Route::post('/posts/{idPost}/report', [ReportApiController::class, 'storePostReport']);

    // Interaksi postingan (branch Calvin)
    Route::post('/posts/{id}/like', [PostInteractionController::class, 'like']);
    Route::post('/posts/{id}/bookmark', [PostInteractionController::class, 'bookmark']);
    Route::post('/posts/{id}/share', [PostInteractionController::class, 'share']);
    Route::get('/posts/{id}/comments', [PostInteractionController::class, 'comments']);
    Route::post('/posts/{id}/comments', [PostInteractionController::class, 'addComment']);

    // Balasan, like, dan hapus komentar
    Route::post('/comments/{idKomentar}/reply', [CommentApiController::class, 'reply']);
    Route::delete('/comments/{idKomentar}/reply/{replyIndex}', [CommentApiController::class, 'destroyReply']);
    Route::post('/comments/{idKomentar}/like', [CommentApiController::class, 'toggleLike']);
    Route::delete('/comments/{idKomentar}', [CommentApiController::class, 'destroy']);

    // Blokir pengguna
    Route::get('/blocked-users', [BlockApiController::class, 'index']);
    Route::post('/users/{idUser}/block', [BlockApiController::class, 'store']);
    Route::delete('/users/{idUser}/block', [BlockApiController::class, 'destroy']);

    // Pencarian & profil pengguna
    Route::get('/users/search', [ProfileApiController::class, 'searchUsers'])
        ->middleware('throttle:30,1');
    Route::get('/users/{idUser}/profile', [ProfileApiController::class, 'show'])
        ->whereNumber('idUser');
    Route::delete('/users/{idUser}/follow', [ProfileApiController::class, 'unfollow'])
        ->whereNumber('idUser');
    Route::get('/users/{idUser}/followers', [ProfileApiController::class, 'followers'])
        ->whereNumber('idUser');
    Route::get('/users/{idUser}/following', [ProfileApiController::class, 'following'])
        ->whereNumber('idUser');

    // Halaman Account (branch Calvin)
    Route::get('/account/profile', [AccountApiController::class, 'profile']);
    Route::put('/account/profile', [AccountApiController::class, 'updateProfile']);
    Route::put('/account/password', [AccountApiController::class, 'changePassword']);
    Route::get('/account/feed', [AccountApiController::class, 'feed']);
    Route::get('/account/notifications', [AccountApiController::class, 'notifications']);
    Route::put('/account/notifications/read-all', [AccountApiController::class, 'markAllNotificationsRead']);
    Route::put('/account/notifications/{id}/read', [AccountApiController::class, 'markNotificationRead']);
    Route::get('/account/followers', [AccountApiController::class, 'followers']);
    Route::get('/account/following', [AccountApiController::class, 'following']);
    Route::post('/users/{userId}/follow', [AccountApiController::class, 'toggleFollow']);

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
