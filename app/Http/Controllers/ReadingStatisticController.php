<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Controller API untuk statistik membaca pengguna aplikasi TaleMark.
 * Menghitung ringkasan mingguan dan bulanan berdasarkan data dari tabel:
 * - `user_books` (status baca, progres halaman)
 * - `reading_streaks` (streak membaca, rekor, dan tanggal terakhir)
 */
class ReadingStatisticController extends Controller
{
    private const TABEL_USER_BOOKS = 'user_books';
    private const TABEL_READING_STREAKS = 'reading_streaks';

    /**
     * Daftar status yang dianggap buku telah selesai dibaca.
     *
     * @var array<int, string>
     */
    private const STATUS_SELESAI = ['completed', 'selesai', 'finished', 'read'];

    /**
     * Daftar status yang dianggap buku sedang dibaca.
     *
     * @var array<int, string>
     */
    private const STATUS_SEDANG_BACA = ['reading', 'sedang_dibaca', 'currently_reading'];

    /**
     * Mengambil statistik membaca pengguna (ringkasan mingguan, bulanan, dan streak).
     *
     * Endpoint: GET /api/reading-statistics
     * Hanya untuk pengguna yang sedang login (Sanctum Bearer Token).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Pengguna tidak terautentikasi. Silakan login terlebih dahulu.',
            ], 401);
        }

        $userId = $user->id;
        $now = Carbon::now();

        // 1. Ambil nama kolom dinamis sesuai struktur tabel aktual
        $statusCol = $this->getStatusColumn();
        $pageCol = $this->getPageColumn();
        $finishedCol = $this->getFinishedDateColumn();

        // 2. Ringkasan Mingguan (Senin s/d Minggu minggu berjalan)
        $weeklySummary = $this->getWeeklySummary($userId, $now, $statusCol, $pageCol, $finishedCol);

        // 3. Ringkasan Bulanan (Awal s/d Akhir bulan berjalan)
        $monthlySummary = $this->getMonthlySummary($userId, $now, $statusCol, $pageCol, $finishedCol);

        // 4. Data Streak Membaca (dari reading_streaks dan aktivitas minggu ini)
        $streakData = $this->getStreakData($userId, $now);

        // 5. Ringkasan Keseluruhan / All-Time (untuk kelengkapan kartu profil & library)
        $allTimeSummary = $this->getAllTimeSummary($userId, $statusCol, $pageCol);

        // 6. Tanggapi dengan format JSON terstruktur yang siap dikonsumsi Flutter
        return response()->json([
            'success' => true,
            'message' => 'Statistik membaca berhasil diambil.',
            'data'    => [
                'user' => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
                'streak'   => $streakData,
                'weekly'   => $weeklySummary,
                'monthly'  => $monthlySummary,
                'all_time' => $allTimeSummary,
            ],
        ], 200);
    }

    /**
     * Hitung ringkasan membaca mingguan (Senin s/d Minggu minggu ini).
     *
     * @return array{label: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float}
     */
    private function getWeeklySummary(int $userId, Carbon $now, string $statusCol, string $pageCol, string $finishedCol): array
    {
        $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $endOfWeek = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        // Jumlah buku yang selesai pada minggu ini
        $completedBooks = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->whereIn($statusCol, self::STATUS_SELESAI)
            ->where(function ($query) use ($startOfWeek, $endOfWeek, $finishedCol) {
                if ($finishedCol !== 'updated_at') {
                    $query->whereBetween($finishedCol, [$startOfWeek, $endOfWeek])
                        ->orWhere(function ($q) use ($startOfWeek, $endOfWeek, $finishedCol) {
                            $q->whereNull($finishedCol)
                                ->whereBetween('updated_at', [$startOfWeek, $endOfWeek]);
                        });
                } else {
                    $query->whereBetween('updated_at', [$startOfWeek, $endOfWeek]);
                }
            })
            ->count();

        // Total halaman yang dibaca pada minggu ini
        $totalPagesRead = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->where(function ($query) use ($startOfWeek, $endOfWeek, $finishedCol) {
                $query->whereBetween('updated_at', [$startOfWeek, $endOfWeek]);
                if ($finishedCol !== 'updated_at') {
                    $query->orWhereBetween($finishedCol, [$startOfWeek, $endOfWeek]);
                }
            })
            ->sum($pageCol);

        return [
            'label'                 => 'Minggu Ini',
            'start_date'            => $startOfWeek->toDateString(),
            'end_date'              => $endOfWeek->toDateString(),
            'completed_books'       => $completedBooks,
            'total_pages_read'      => $totalPagesRead,
            'average_pages_per_day' => round($totalPagesRead / 7, 1),
        ];
    }

    /**
     * Hitung ringkasan membaca bulanan (Awal s/d Akhir bulan berjalan).
     *
     * @return array{label: string, month_name: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float}
     */
    private function getMonthlySummary(int $userId, Carbon $now, string $statusCol, string $pageCol, string $finishedCol): array
    {
        $startOfMonth = $now->copy()->startOfMonth()->startOfDay();
        $endOfMonth = $now->copy()->endOfMonth()->endOfDay();

        // Jumlah buku yang selesai pada bulan ini
        $completedBooks = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->whereIn($statusCol, self::STATUS_SELESAI)
            ->where(function ($query) use ($startOfMonth, $endOfMonth, $finishedCol) {
                if ($finishedCol !== 'updated_at') {
                    $query->whereBetween($finishedCol, [$startOfMonth, $endOfMonth])
                        ->orWhere(function ($q) use ($startOfMonth, $endOfMonth, $finishedCol) {
                            $q->whereNull($finishedCol)
                                ->whereBetween('updated_at', [$startOfMonth, $endOfMonth]);
                        });
                } else {
                    $query->whereBetween('updated_at', [$startOfMonth, $endOfMonth]);
                }
            })
            ->count();

        // Total halaman yang dibaca pada bulan ini
        $totalPagesRead = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->where(function ($query) use ($startOfMonth, $endOfMonth, $finishedCol) {
                $query->whereBetween('updated_at', [$startOfMonth, $endOfMonth]);
                if ($finishedCol !== 'updated_at') {
                    $query->orWhereBetween($finishedCol, [$startOfMonth, $endOfMonth]);
                }
            })
            ->sum($pageCol);

        $daysInMonth = $now->daysInMonth ?: 30;

        return [
            'label'                 => 'Bulan Ini',
            'month_name'            => $now->locale('id')->isoFormat('MMMM YYYY'),
            'start_date'            => $startOfMonth->toDateString(),
            'end_date'              => $endOfMonth->toDateString(),
            'completed_books'       => $completedBooks,
            'total_pages_read'      => $totalPagesRead,
            'average_pages_per_day' => round($totalPagesRead / $daysInMonth, 1),
        ];
    }

    /**
     * Mengambil informasi streak membaca dari tabel `reading_streaks`
     * dan menyusun status aktif 7 hari (Senin - Minggu) untuk komponen visual TaleMark.
     *
     * @return array{current_streak: int, longest_streak: int, last_read_date: ?string, days_this_week: array<int, array{day: string, day_name: string, date: string, full_date: string, active: bool}>}
     */
    private function getStreakData(int $userId, Carbon $now): array
    {
        $streakRecord = null;
        try {
            if (Schema::hasTable(self::TABEL_READING_STREAKS)) {
                $streakRecord = DB::table(self::TABEL_READING_STREAKS)
                    ->where('user_id', $userId)
                    ->latest('updated_at')
                    ->first();
            }
        } catch (\Throwable) {
            // Abaikan pengecualian skema jika tabel belum dibuat di database
        }

        $currentStreak = 0;
        $longestStreak = 0;
        $lastReadDate = null;

        if ($streakRecord) {
            $currentStreak = (int) ($streakRecord->current_streak ?? $streakRecord->streak_count ?? 0);
            $longestStreak = (int) ($streakRecord->longest_streak ?? $currentStreak);
            $lastReadDate = isset($streakRecord->last_read_date)
                ? Carbon::parse($streakRecord->last_read_date)->toDateString()
                : null;
        }

        // Susun 7 hari minggu berjalan (Senin s/d Minggu)
        // Format label hari: S (Senin), S (Selasa), R (Rabu), K (Kamis), J (Jumat), S (Sabtu), M (Minggu)
        $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY);
        $todayDate = $now->toDateString();
        $daysThisWeek = [];

        // Inisial satu huruf bahasa Indonesia untuk hari Senin-Minggu
        $initials = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];

        for ($i = 0; $i < 7; $i++) {
            $dayDate = $startOfWeek->copy()->addDays($i);
            $dayDateString = $dayDate->toDateString();

            // Cek keaktifan membaca pada hari ini:
            // 1. Tanggal berada dalam rentang streak aktif (sampai last_read_date)
            // 2. Atau ada pembaruan aktivitas membaca di user_books pada hari tersebut
            $isActive = false;

            if ($lastReadDate && $currentStreak > 0) {
                $lastRead = Carbon::parse($lastReadDate)->startOfDay();
                $streakStart = $lastRead->copy()->subDays($currentStreak - 1);
                $target = $dayDate->copy()->startOfDay();

                if ($target->betweenIncluded($streakStart, $lastRead)) {
                    $isActive = true;
                }
            }

            // Jika belum aktif, cek apakah ada update buku pada tanggal ini
            if (! $isActive && $dayDateString <= $todayDate) {
                try {
                    $hasActivity = DB::table(self::TABEL_USER_BOOKS)
                        ->where('user_id', $userId)
                        ->whereDate('updated_at', $dayDateString)
                        ->exists();

                    if ($hasActivity) {
                        $isActive = true;
                    }
                } catch (\Throwable) {
                    // Abaikan jika query gagal
                }
            }

            $daysThisWeek[] = [
                'day'       => $initials[$i],
                'day_name'  => $dayDate->locale('id')->isoFormat('dddd'),
                'date'      => $dayDate->format('j'),
                'full_date' => $dayDateString,
                'active'    => $isActive,
            ];
        }

        return [
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'last_read_date' => $lastReadDate,
            'days_this_week' => $daysThisWeek,
        ];
    }

    /**
     * Hitung statistik kumulatif keseluruhan (all-time).
     *
     * @return array{total_completed_books: int, total_pages_read: int, currently_reading_books: int}
     */
    private function getAllTimeSummary(int $userId, string $statusCol, string $pageCol): array
    {
        $totalCompleted = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->whereIn($statusCol, self::STATUS_SELESAI)
            ->count();

        $totalPages = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->sum($pageCol);

        $currentlyReading = (int) DB::table(self::TABEL_USER_BOOKS)
            ->where('user_id', $userId)
            ->whereIn($statusCol, self::STATUS_SEDANG_BACA)
            ->count();

        return [
            'total_completed_books'   => $totalCompleted,
            'total_pages_read'        => $totalPages,
            'currently_reading_books' => $currentlyReading,
        ];
    }

    /**
     * Mendapatkan nama kolom status baca secara adaptif.
     */
    private function getStatusColumn(): string
    {
        try {
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'status_baca')) {
                return 'status_baca';
            }
        } catch (\Throwable) {
        }

        return 'status';
    }

    /**
     * Mendapatkan nama kolom progres halaman secara adaptif.
     */
    private function getPageColumn(): string
    {
        try {
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'progres_halaman')) {
                return 'progres_halaman';
            }
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'progress_page')) {
                return 'progress_page';
            }
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'pages_read')) {
                return 'pages_read';
            }
        } catch (\Throwable) {
        }

        return 'current_page';
    }

    /**
     * Mendapatkan nama kolom tanggal selesai secara adaptif.
     */
    private function getFinishedDateColumn(): string
    {
        try {
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'finished_at')) {
                return 'finished_at';
            }
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'completed_at')) {
                return 'completed_at';
            }
            if (Schema::hasColumn(self::TABEL_USER_BOOKS, 'tanggal_selesai')) {
                return 'tanggal_selesai';
            }
        } catch (\Throwable) {
        }

        return 'updated_at';
    }
}
