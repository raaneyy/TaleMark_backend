<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReadingActivityRecorder
{
    // Minimal halaman per hari supaya streak menyala
    public const DAILY_TARGET = 3;

    // Streak mati kalau tidak menyala selama sekian hari berturut-turut
    public const MAX_MISSED_DAYS = 5;

    /**
     * Mencatat aktivitas membaca pengguna ke tabel `statistik_user` dan `streak`.
     */
    public function record(int $userId, int $pagesRead, bool $bookFinished): void
    {
        $pagesToAdd = max(0, $pagesRead);

        if ($pagesToAdd <= 0 && ! $bookFinished) {
            return;
        }

        DB::transaction(function () use ($userId, $pagesToAdd, $bookFinished): void {
            $now = Carbon::now();
            $today = $now->toDateString();

            $pagesToday = $this->recordDailyStat($userId, $today, $pagesToAdd, $bookFinished);
            $this->recordStreak($userId, $today, $now, $pagesToday);
        });
    }

    private function recordDailyStat(int $userId, string $today, int $pagesToAdd, bool $bookFinished): int
    {
        $stat = DB::table('statistik_user')
            ->where('id_user', $userId)
            ->whereDate('date', $today)
            ->lockForUpdate()
            ->first();

        $booksToAdd = $bookFinished ? 1 : 0;

        if ($stat !== null) {
            $newTotal = (int) $stat->page_total + $pagesToAdd;

            DB::table('statistik_user')
                ->where('id_statistik_user', $stat->id_statistik_user)
                ->update([
                    'page_total' => $newTotal,
                    'book_total' => (int) $stat->book_total + $booksToAdd,
                ]);

            return $newTotal;
        }

        DB::table('statistik_user')->insert([
            'id_user' => $userId,
            'page_total' => $pagesToAdd,
            'book_total' => $booksToAdd,
            'date' => $today,
        ]);

        return $pagesToAdd;
    }

    private function recordStreak(int $userId, string $today, Carbon $now, int $pagesToday): void
    {
        // Belum capai target halaman hari ini, streak tidak disentuh
        if ($pagesToday < self::DAILY_TARGET) {
            return;
        }

        $streak = DB::table('streak')
            ->where('id_user', $userId)
            ->lockForUpdate()
            ->first();

        $nowString = $now->toDateTimeString();

        if ($streak === null) {
            DB::table('streak')->insert([
                'id_user' => $userId,
                'current_streak' => 1,
                'longest_streak' => 1,
                'last_read_date' => $today,
                'update_at' => $nowString,
            ]);

            return;
        }

        $lastReadDate = $streak->last_read_date !== null
            ? Carbon::parse($streak->last_read_date)->toDateString()
            : null;

        if ($lastReadDate === $today) {
            // Hari ini sudah dihitung, jangan ditambah dua kali
            $currentStreak = (int) $streak->current_streak;
        } elseif ($lastReadDate === null) {
            $currentStreak = 1;
        } else {
            // Jumlah hari yang terlewat di antara bacaan terakhir dan hari ini
            $gapDays = (int) abs(
                Carbon::parse($lastReadDate)->startOfDay()
                    ->diffInDays(Carbon::parse($today)->startOfDay())
            );
            $missedDays = $gapDays - 1;

            $currentStreak = $missedDays < self::MAX_MISSED_DAYS
                ? (int) $streak->current_streak + 1
                : 1;
        }

        $longestStreak = max((int) $streak->longest_streak, $currentStreak);

        DB::table('streak')
            ->where('id_streak', $streak->id_streak)
            ->update([
                'current_streak' => $currentStreak,
                'longest_streak' => $longestStreak,
                'last_read_date' => $today,
                'update_at' => $nowString,
            ]);
    }
}