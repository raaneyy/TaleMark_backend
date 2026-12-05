<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthApiController extends Controller
{
    /**
     * Mendaftarkan akun pengguna baru dan mengembalikan token Sanctum.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'token' => $token,
            'user' => $user,
        ], 201);
    }

    /**
     * Melakukan autentikasi pengguna menggunakan email dan kata sandi.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi tidak cocok.'],
            ]);
        }

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $user,
        ]);
    }

    /**
     * Melakukan autentikasi atau registrasi pengguna melalui akun Google.
     */
    public function loginWithGoogle(Request $request): JsonResponse
    {
        $idToken = $request->input('id_token');
        $accessToken = $request->input('access_token');
        $name = $request->input('name');
        $email = $request->input('email');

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
                }
            } catch (\Exception) {
                // Lewati verifikasi eksternal jika koneksi bermasalah
            }
        } elseif ($accessToken) {
            try {
                $googleRes = Http::timeout(10)->withToken($accessToken)
                    ->get('https://www.googleapis.com/oauth2/v3/userinfo');

                if ($googleRes->successful()) {
                    $googleData = $googleRes->json();
                    $email = $googleData['email'] ?? $email;
                    $name = $googleData['name'] ?? $name;
                }
            } catch (\Exception) {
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

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(32),
            ]);
        }

        $token = $user->createToken('talemark-mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'token' => $token,
            'user' => $user,
        ]);
    }

    /**
     * Menghapus token akses Sanctum yang sedang aktif.
     */
    public function logout(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();

        if ($currentToken instanceof PersonalAccessToken) {
            $currentToken->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    /**
     * Mengubah kata sandi pengguna terautentikasi dan mencabut token perangkat lain.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (! Hash::check($validated['kata_sandi_lama'], $user->password)) {
            throw ValidationException::withMessages([
                'kata_sandi_lama' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        $user->update([
            'password' => $validated['kata_sandi_baru'],
        ]);

        // Cabut semua token lain agar perangkat lain wajib masuk ulang
        $currentToken = $user->currentAccessToken();
        if ($currentToken instanceof PersonalAccessToken) {
            $user->tokens()->where('id', '!=', $currentToken->id)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diubah.',
        ]);
    }
}
