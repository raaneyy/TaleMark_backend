<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\RoleAuditController;
use App\Http\Controllers\UnauthorizedAuditController;


Route::get('/hello', function () {
    return response()->json([
        'success' => true,
        'message' => 'Laravel berhasil terhubung dengan Flutter!'
    ]);
});

// Autentikasi pengguna
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);
Route::post('/login/google', [AuthApiController::class, 'loginWithGoogle']);

// Endpoint yang membutuhkan token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    });
});

// Audit DML library untuk Praktikum Tim (Nomor 3)
Route::post('/audit-library', [LibraryController::class, 'store']);
Route::put('/audit-library/{id}', [LibraryController::class, 'update']);
Route::delete('/audit-library/{id}', [LibraryController::class, 'destroy']);

// Audit perubahan role untuk Praktikum Tim (Nomor 4)
Route::post('/audit-role-change', [RoleAuditController::class, 'store']);

// Audit unauthorized action untuk Praktikum Tim (Nomor 5)
Route::delete('/audit-restricted/users/{targetId}', [UnauthorizedAuditController::class, 'restrictedAction']);
