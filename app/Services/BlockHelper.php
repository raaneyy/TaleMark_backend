<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class BlockHelper
{
    /**
     * Mengambil semua ID user yang saling terblokir dengan $userId (dua arah:
     * user yang diblokir oleh $userId MAUPUN user yang memblokir $userId).
     *
     * @return array<int, int>
     */
    public static function getBlockedUserIds(int $userId): array
    {
        $rows = DB::table('user_blocks')
            ->where('blocker_id', $userId)
            ->orWhere('blocked_id', $userId)
            ->select('blocker_id', 'blocked_id')
            ->get();

        $ids = [];
        foreach ($rows as $row) {
            $blocker = (int) $row->blocker_id;
            $blocked = (int) $row->blocked_id;
            $other = ($blocker === $userId) ? $blocked : $blocker;
            if ($other !== $userId) {
                $ids[$other] = $other;
            }
        }

        return array_values($ids);
    }

    /**
     * Mengambil ID user yang diblokir oleh $userId saja (satu arah).
     * Dipakai untuk status tampilan Feed kosong tanpa membocorkan siapa yang memblokir $userId.
     *
     * @return array<int, int>
     */
    public static function getBlockedByMeIds(int $userId): array
    {
        return DB::table('user_blocks')
            ->where('blocker_id', $userId)
            ->pluck('blocked_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    //cek apakah ada hubungan blokir dua arah antara userA dan userB
    public static function isBlockedBetween(int $userA, int $userB): bool
    {
        if ($userA === $userB) {
            return false;
        }

        return DB::table('user_blocks')
            ->where(function ($q) use ($userA, $userB) {
                $q->where('blocker_id', $userA)->where('blocked_id', $userB);
            })
            ->orWhere(function ($q) use ($userA, $userB) {
                $q->where('blocker_id', $userB)->where('blocked_id', $userA);
            })
            ->exists();
    }

    //respon 404 semua biar yang terblokir nggak bisa ngebedain antara konten/pengguna yang dihapus dengan akun yang memblokirnya
    public static function notAvailableResponse(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Konten atau pengguna tidak tersedia.',
        ], 404);
    }
}
