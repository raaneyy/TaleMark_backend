<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BlockApiController extends Controller
{
    private function blockedAccountResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    // bikin handle dari username, kalau kosong ambil bagian depan email
    private function makeHandle($username, $email): string
    {
        if (!empty($username)) {
            return '@' . $username;
        }
        $emailParts = explode('@', (string) $email);
        return '@' . ($emailParts[0] ?? 'reader');
    }

    // GET /api/blocked-users : daftar akun yang diblokir oleh user login
    public function index(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $rows = DB::table('user_blocks')
            ->join('users', 'user_blocks.blocked_id', '=', 'users.id')
            ->where('user_blocks.blocker_id', $user->id)
            ->orderBy('user_blocks.created_at', 'desc')
            ->select(
                'users.id',
                'users.name',
                'users.username',
                'users.email',
                'user_blocks.created_at as blocked_at'
            )
            ->get();

        $data = [];
        foreach ($rows as $row) {
            $blockedDate = null;
            if (!empty($row->blocked_at)) {
                try {
                    $blockedDate = Carbon::parse($row->blocked_at)->format('d M Y');
                } catch (\Throwable $e) {
                    $blockedDate = null;
                }
            }

            $data[] = [
                'id_user' => (int) $row->id,
                'name' => $row->name ?? 'Pengguna',
                'handle' => $this->makeHandle($row->username, $row->email),
                'blocked_at' => $row->blocked_at,
                'blocked_date' => $blockedDate,
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($data),
            'data' => $data,
        ]);
    }

    // blokir pengguna lain (POST /api/users/{idUser}/block)
    public function store(Request $request, $idUser)
    {
        $user = $request->user();
        // kalau akun yang lagi login udah nggak aktif, langsung ditolak
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        if ($targetId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        if ($targetId === (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat memblokir akunmu sendiri.',
            ], 422);
        }

        $target = DB::table('users')
            ->where('id', $targetId)
            ->select('id', 'name', 'username', 'email')
            ->first();

        if (!$target) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $targetName = $target->name ?? 'Pengguna';

        $inserted = 0;

        DB::transaction(function () use ($user, $targetId, &$inserted) {
            // Simpan blokir secara idempoten (aman dari ketukan ganda bersamaan)
            $inserted = DB::table('user_blocks')->insertOrIgnore([
                'blocker_id' => $user->id,
                'blocked_id' => $targetId,
                'created_at' => now(),
            ]);

            // Putus hubungan follow dua arah (A -> B dan B -> A) dalam satu transaksi
            DB::table('user_follows')
                ->where(function ($q) use ($user, $targetId) {
                    $q->where('follower_id', $user->id)
                        ->where('following_id', $targetId);
                })
                ->orWhere(function ($q) use ($user, $targetId) {
                    $q->where('follower_id', $targetId)
                        ->where('following_id', $user->id);
                })
                ->delete();
        });

        if ($inserted === 0) {
            return response()->json([
                'success' => true,
                'already_blocked' => true,
                'message' => $targetName . ' sudah diblokir.',
            ], 200);
        }

        return response()->json([
            'success' => true,
            'already_blocked' => false,
            'message' => $targetName . ' diblokir.',
            'data' => [
                'id_user' => $targetId,
                'name' => $targetName,
                'handle' => $this->makeHandle($target->username, $target->email),
            ],
        ], 201);
    }

    // buka blokir pengguna (DELETE /api/users/{idUser}/block)
    public function destroy(Request $request, $idUser)
    {
        $user = $request->user();
        // sama kayak di atas, cek akun masih aktif
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedAccountResponse();
        }

        $targetId = (int) $idUser;
        DB::table('user_blocks')
            ->where('blocker_id', $user->id)
            ->where('blocked_id', $targetId)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Blokir berhasil dibuka.',
        ]);
    }
}
