<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminAuthController extends Controller
{
    /**
     * Tambah data admin baru dengan password langsung di-hash.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_.-]+$/', Rule::unique('admin', 'username')],
            'nama'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('admin', 'email')],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'username.required' => 'Nama pengguna wajib diisi.',
            'username.unique'   => 'Nama pengguna sudah digunakan.',
            'nama.required'     => 'Nama lengkap wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'email.unique'      => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min'      => 'Kata sandi minimal 8 karakter.',
        ]);

        $idAdminBaru = DB::table('admin')->insertGetId([
            'username' => $validated['username'],
            'nama'     => $validated['nama'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'foto'     => null,
        ]);

        return back()->with('success', "Admin baru (#{$idAdminBaru}) berhasil ditambahkan dengan kata sandi terenkripsi.");
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = DB::table('admin')
            ->where('email', $credentials['email'])
            ->first();
        $isValidPassword = false;

        if ($admin) {
            if (str_starts_with((string) $admin->password, '$2y$')) {
                $isValidPassword = Hash::check($credentials['password'], $admin->password);
            } elseif (hash_equals((string) $admin->password, $credentials['password'])) {
                $isValidPassword = true;

                // Otomatis upgrade password plain-text lama ke Bcrypt
                DB::table('admin')
                    ->where('id_admin', $admin->id_admin)
                    ->update(['password' => Hash::make($credentials['password'])]);
            }
        }

        if (
            !$admin ||
            !$isValidPassword
        ) {
            $rawEmail = (string) ($credentials['email'] ?? '');
            $maskedEmail = null;
            if ($rawEmail !== '' && str_contains($rawEmail, '@')) {
                [$local, $domain] = explode('@', $rawEmail, 2);
                $maskedEmail = substr($local, 0, 1) . '***@' . $domain;
            }

            DB::table('audit_logs')->insert([
                'actor_id'     => null,
                'actor_type'   => 'unknown_or_unverified',
                'event_type'   => 'LOGIN_FAILED',
                'action'       => 'LOGIN',
                'object_type'  => 'admin',
                'object_id'    => $admin ? (string) $admin->id_admin : null,
                'route'        => $request->path(),
                'method'       => $request->method(),
                'result'       => 'FAILURE',
                'status_code'  => 401,
                'request_id'   => $request->header('X-Request-ID'),
                'ip_address'   => $request->ip(),
                'details'      => json_encode([
                    'guard'        => 'admin_session',
                    'reason'       => 'invalid_credentials',
                    'masked_email' => $maskedEmail,
                ]),
                'created_at'   => now(),
            ]);

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Email atau kata sandi salah.');
        }

        $request->session()->regenerate();

        $request->session()->put('admin_id', $admin->id_admin);

        DB::table('audit_logs')->insert([
            'actor_id'     => (string) $admin->id_admin,
            'actor_type'   => 'admin',
            'event_type'   => 'LOGIN_SUCCESS',
            'action'       => 'LOGIN',
            'object_type'  => 'admin',
            'object_id'    => (string) $admin->id_admin,
            'route'        => $request->path(),
            'method'       => $request->method(),
            'result'       => 'SUCCESS',
            'status_code'  => 200,
            'request_id'   => $request->header('X-Request-ID'),
            'ip_address'   => $request->ip(),
            'details'      => json_encode([
                'guard'   => 'admin_session',
                'channel' => 'talemark_admin_web',
            ]),
            'created_at'   => now(),
        ]);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        // Hapus data session admin
        $request->session()->forget('admin_id');

        // Invalidate session & regenerate CSRF token demi keamanan
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Redirect kembali ke halaman login (sesuaikan nama route jika berbeda)
        return redirect()->route('admin.login')->with('success', 'Berhasil keluar.');
    }
}