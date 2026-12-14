<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'nullable|string|max:50|regex:/^[A-Za-z0-9_.-]+$/|unique:user,username',
            'email' => 'required|email|max:100|unique:user,email',
            'password' => 'required|string|min:8',
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $hashed = User::hashPasswordWithSalt($validated['password']);
        $username = $validated['username'] ?? User::generateUniqueUsername($validated['email']);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'],
            'salt' => $hashed['salt'],
            'password' => $hashed['password'],
            'status_akun' => 'aktif',
        ]);

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! $user->verifyPassword($validated['password'])) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak cocok.'],
            ]);
        }

        if (! $user->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang nonaktif atau diblokir.',
            ], 403);
        }

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function loginWithGoogle(Request $request): JsonResponse
    {
        $idToken = $request->input('id_token');
        $accessToken = $request->input('access_token');
        $name = $request->input('name');
        $email = $request->input('email');
        $googleId = $request->input('google_id');

        // Verifikasi token ke server Google jika token tersedia
        if ($idToken) {
            try {
                $googleRes = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $idToken,
                ]);

                if ($googleRes->successful()) {
                    $googleData = $googleRes->json();
                    $email = $googleData['email'] ?? $email;
                    $name = $googleData['name'] ?? $name;
                    $googleId = $googleData['sub'] ?? $googleId;
                }
            } catch (\Exception $e) {
                // Lewati verifikasi eksternal jika koneksi bermasalah
            }
        } elseif ($accessToken) {
            try {
                $googleRes = Http::timeout(10)->withToken($accessToken)
                    ->get('https://www.googleapis.com/oauth2/v3/
                    // info');

                if ($googleRes->successful()) {
                    $googleData = $googleRes->json();
                    $email = $googleData['email'] ?? $email;
                    $name = $googleData['name'] ?? $name;
                    $googleId = $googleData['sub'] ?? $googleId;
                }
            } catch (\Exception $e) {
                // Lewati verifikasi eksternal jika koneksi bermasalah
            }
        }

        if (empty($email)) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendapatkan data akun Google.',
            ], 422);
        }

        $name = Str::limit($name ?: explode('@', $email)[0], 100, '');

        // Cari pengguna berdasarkan email atau buat akun baru
        $user = User::where('email', $email)->first();

        if (! $user) {
            $hashed = User::hashPasswordWithSalt(Str::random(24));

            $attributes = [
                'name' => $name,
                'username' => User::generateUniqueUsername($email),
                'email' => $email,
                'salt' => $hashed['salt'],
                'password' => $hashed['password'],
                'status_akun' => 'aktif',
            ];

            if ($googleId && Schema::hasColumn('user', 'google_id')) {
                $attributes['google_id'] = $googleId;
            }

            $user = User::create($attributes);
        } elseif ($googleId && empty($user->google_id) && Schema::hasColumn('user', 'google_id')) {
            $user->update(['google_id' => $googleId]);
        }

        if (! $user->isActive()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang nonaktif atau diblokir.',
            ], 403);
        }

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    /**
     * Change the authenticated user's password and revoke other device tokens.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->verifyPassword($request->kata_sandi_lama)) {
            throw ValidationException::withMessages([
                'kata_sandi_lama' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        $hashed = User::hashPasswordWithSalt($request->kata_sandi_baru);

        $user->update([
            'salt' => $hashed['salt'],
            'password' => $hashed['password'],
        ]);

        // Cabut semua token lain agar perangkat lain wajib masuk ulang
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $user->tokens()->where('id', '!=', $currentToken->id)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diubah.',
        ]);
    }
}