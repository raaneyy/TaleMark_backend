<?php

use App\Http\Controllers\Api\AccountNotificationController;
use App\Http\Controllers\Api\AccountProfileController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BookScanApiController;
use App\Http\Controllers\Api\FeedPostController;
use App\Http\Controllers\Api\PostCommentController;
use App\Http\Controllers\Api\QuoteApiController;
use App\Http\Controllers\Api\ReadingSessionApiController;
use App\Http\Controllers\Api\UserFollowController;
use App\Http\Controllers\Api\WeeklyRecapApiController;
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

// ==========================================
// Fitur Prioritas 3 Menengah (Calvin)
// ==========================================

// 1. F016 - Kutipan Favorit
Route::get('/quotes', [QuoteApiController::class, 'index']);
Route::post('/quotes', [QuoteApiController::class, 'store']);
Route::get('/quotes/{id}', [QuoteApiController::class, 'show']);
Route::put('/quotes/{id}', [QuoteApiController::class, 'update']);
Route::match(['put', 'patch'], '/quotes/{id}/favorite', [QuoteApiController::class, 'toggleFavorite']);
Route::delete('/quotes/{id}', [QuoteApiController::class, 'destroy']);

// 2. F014 - Timer Membaca (Sesi Baca)
Route::get('/reading-sessions', [ReadingSessionApiController::class, 'index']);
Route::get('/reading-sessions/today', [ReadingSessionApiController::class, 'today']);
Route::post('/reading-sessions', [ReadingSessionApiController::class, 'store']);
Route::get('/reading-sessions/{id}', [ReadingSessionApiController::class, 'show']);
Route::delete('/reading-sessions/{id}', [ReadingSessionApiController::class, 'destroy']);

// 3. F013 - Rekap Mingguan
Route::get('/stats/weekly-recap', [WeeklyRecapApiController::class, 'index']);

// 4. F006 - Scan Barcode/ISBN & Katalog Buku
Route::get('/books', [BookScanApiController::class, 'index']);
Route::get('/books/scan/{isbn}', [BookScanApiController::class, 'scan']);
Route::post('/books/scan/save', [BookScanApiController::class, 'save']);
Route::get('/books/{id}', [BookScanApiController::class, 'show']);

// ==========================================
// Fitur Sosial Publik & Profil Pengguna
// ==========================================
Route::get('/users/{user}', [UserFollowController::class, 'show']);
Route::get('/users/{user}/followers', [UserFollowController::class, 'followers']);
Route::get('/users/{user}/following', [UserFollowController::class, 'following']);

Route::get('/posts', [FeedPostController::class, 'index']);
Route::get('/posts/{post}', [FeedPostController::class, 'show']);
Route::get('/posts/{post}/comments', [PostCommentController::class, 'index']);
Route::post('/posts/{post}/share', [FeedPostController::class, 'share']);

// Endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });

    // Account: Profil, Pengaturan, Followers/Following, Bookmarks, Notifikasi
    Route::prefix('account')->group(function () {
        Route::get('/profile', [AccountProfileController::class, 'show']);
        Route::match(['put', 'patch'], '/profile', [AccountProfileController::class, 'update']);
        Route::post('/avatar', [AccountProfileController::class, 'updateAvatar']);
        Route::delete('/avatar', [AccountProfileController::class, 'destroyAvatar']);
        Route::match(['put', 'patch'], '/password', [AccountProfileController::class, 'updatePassword']);

        Route::get('/feed', [FeedPostController::class, 'accountFeed']);
        Route::get('/posts', [FeedPostController::class, 'myPosts']);
        Route::get('/followers', [UserFollowController::class, 'followers']);
        Route::get('/following', [UserFollowController::class, 'following']);
        Route::get('/bookmarks', [AccountProfileController::class, 'bookmarks']);

        Route::get('/notifications', [AccountNotificationController::class, 'index']);
        Route::match(['put', 'patch'], '/notifications/read-all', [AccountNotificationController::class, 'markAllAsRead']);
        Route::match(['put', 'patch'], '/notifications/{notification}/read', [AccountNotificationController::class, 'markAsRead']);
    });

    // Aksi Follow/Unfollow Pengguna
    Route::post('/users/{user}/follow', [UserFollowController::class, 'toggle']);

    // Aksi Postingan Feed, Like, Bookmark & Komentar
    Route::post('/posts', [FeedPostController::class, 'store']);
    Route::match(['put', 'patch'], '/posts/{post}', [FeedPostController::class, 'update']);
    Route::delete('/posts/{post}', [FeedPostController::class, 'destroy']);
    Route::post('/posts/{post}/like', [FeedPostController::class, 'toggleLike']);
    Route::post('/posts/{post}/bookmark', [FeedPostController::class, 'toggleBookmark']);
    Route::post('/posts/{post}/comments', [PostCommentController::class, 'store']);
    Route::delete('/comments/{comment}', [PostCommentController::class, 'destroy']);
});
