<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller API untuk statistik membaca pengguna aplikasi TaleMark.
 * Menghitung ringkasan mingguan, bulanan, total, dan streak berdasarkan tabel:
 * - `statistik_user` (id_statistik_user, id_user, page_total, book_total, date)
 * - `streak` (id_streak, id_user, longest_streak, current_streak, last_read_date, update_at)
 * - `library` (id_library, id_user, id_buku, status_baca, current_page, finished_at, created_at, updated_at)
 */
class ReadingStatisticController extends Controller
{
    private const TABEL_LIBRARY = 'library';

    private const TABEL_STREAK = 'streak';

    private const TABEL_STATISTIK_USER = 'statistik_user';

    /**
     * Mengambil statistik membaca pengguna (ringkasan mingguan, bulanan, total, dan streak).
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

        $userId = (int) $user->id;
        $now = Carbon::now();

        $weeklySummary = $this->getWeeklySummary($userId, $now);
        $monthlySummary = $this->getMonthlySummary($userId, $now);
        $streakData = $this->getStreakData($userId, $now);
        $allTimeSummary = $this->getAllTimeSummary($userId);

        return response()->json([
            'success' => true,
            'message' => 'Statistik membaca berhasil diambil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'streak' => $streakData,
                'weekly' => $weeklySummary,
                'monthly' => $monthlySummary,
                'all_time' => $allTimeSummary,
            ],
        ], 200);
    }

    /**
     * Hitung ringkasan membaca 7 hari terakhir dari tabel `statistik_user`.
     *
     * @return array{label: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float}
     */
    private function getWeeklySummary(int $userId, Carbon $now): array
    {
        $startDate = $now->copy()->subDays(6)->toDateString();
        $endDate = $now->toDateString();

        $summary = DB::table(self::TABEL_STATISTIK_USER)
            ->where('id_user', $userId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->selectRaw('COALESCE(SUM(book_total), 0) as total_books, COALESCE(SUM(page_total), 0) as total_pages')
            ->first();

        $completedBooks = (int) ($summary->total_books ?? 0);
        $totalPagesRead = (int) ($summary->total_pages ?? 0);

        return [
            'label' => 'Minggu Ini',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'completed_books' => $completedBooks,
            'total_pages_read' => $totalPagesRead,
            'average_pages_per_day' => round($totalPagesRead / 7, 1),
        ];
    }

    /**
     * Hitung ringkasan membaca bulan berjalan dari tabel `statistik_user`.
     *
     * @return array{label: string, month_name: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float}
     */
    private function getMonthlySummary(int $userId, Carbon $now): array
    {
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();

        $summary = DB::table(self::TABEL_STATISTIK_USER)
            ->where('id_user', $userId)
            ->whereDate('date', '>=', $startOfMonth)
            ->whereDate('date', '<=', $endOfMonth)
            ->selectRaw('COALESCE(SUM(book_total), 0) as total_books, COALESCE(SUM(page_total), 0) as total_pages')
            ->first();

        $completedBooks = (int) ($summary->total_books ?? 0);
        $totalPagesRead = (int) ($summary->total_pages ?? 0);
        $daysInMonth = $now->daysInMonth ?: 30;

        return [
            'label' => 'Bulan Ini',
            'month_name' => $now->locale('id')->isoFormat('MMMM YYYY'),
            'start_date' => $startOfMonth,
            'end_date' => $endOfMonth,
            'completed_books' => $completedBooks,
            'total_pages_read' => $totalPagesRead,
            'average_pages_per_day' => round($totalPagesRead / $daysInMonth, 1),
        ];
    }

    /**
     * Mengambil informasi streak membaca dari tabel `streak`
     * dan aktivitas 7 hari terakhir dari `statistik_user` (page_total > 0).
     *
     * @return array{current_streak: int, longest_streak: int, last_read_date: ?string, days_this_week: array<int, array{day: string, day_name: string, date: string, full_date: string, active: bool}>}
     */
    private function getStreakData(int $userId, Carbon $now): array
    {
        $streakRecord = DB::table(self::TABEL_STREAK)
            ->where('id_user', $userId)
            ->orderByDesc('update_at')
            ->orderByDesc('id_streak')
            ->first();

        $currentStreak = (int) ($streakRecord->current_streak ?? 0);
        $longestStreak = (int) ($streakRecord->longest_streak ?? 0);
        $lastReadDate = isset($streakRecord->last_read_date)
            ? Carbon::parse($streakRecord->last_read_date)->toDateString()
            : null;

        // Streak hangus kalau terakhir baca sebelum kemarin
        if ($lastReadDate === null || Carbon::parse($lastReadDate)->lt($now->copy()->subDay()->startOfDay())) {
            $currentStreak = 0;
        }

        $startDate = $now->copy()->subDays(6)->toDateString();
        $endDate = $now->toDateString();

        $weeklyRows = DB::table(self::TABEL_STATISTIK_USER)
            ->select('date', 'page_total')
            ->where('id_user', $userId)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->get();

        $pagesByDate = [];
        foreach ($weeklyRows as $row) {
            if (! isset($row->date)) {
                continue;
            }

            $dateKey = Carbon::parse($row->date)->toDateString();
            $pagesByDate[$dateKey] = ($pagesByDate[$dateKey] ?? 0) + (int) $row->page_total;
        }

        // Inisial satu huruf bahasa Indonesia untuk hari Senin-Minggu
        $initials = ['S', 'S', 'R', 'K', 'J', 'S', 'M'];
        $startDay = $now->copy()->subDays(6);
        $daysThisWeek = [];

        for ($i = 0; $i < 7; $i++) {
            $dayDate = $startDay->copy()->addDays($i);
            $dayDateString = $dayDate->toDateString();
            $initialIndex = $dayDate->dayOfWeekIso - 1;

            $daysThisWeek[] = [
                'day' => $initials[$initialIndex],
                'day_name' => $dayDate->locale('id')->isoFormat('dddd'),
                'date' => $dayDate->format('j'),
                'full_date' => $dayDateString,
                'active' => ($pagesByDate[$dayDateString] ?? 0) > 0,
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
     * Hitung statistik kumulatif keseluruhan dari `statistik_user` dan jumlah buku per `status_baca` dari `library`.
     *
     * @return array{total_completed_books: int, total_pages_read: int, currently_reading_books: int, books_by_status: object}
     */
    private function getAllTimeSummary(int $userId): array
    {
        $totals = DB::table(self::TABEL_STATISTIK_USER)
            ->where('id_user', $userId)
            ->selectRaw('COALESCE(SUM(book_total), 0) as total_books, COALESCE(SUM(page_total), 0) as total_pages')
            ->first();

        $totalCompleted = (int) ($totals->total_books ?? 0);
        $totalPages = (int) ($totals->total_pages ?? 0);

        $booksByStatus = DB::table(self::TABEL_LIBRARY)
            ->select('status_baca')
            ->selectRaw('COUNT(*) as total')
            ->where('id_user', $userId)
            ->groupBy('status_baca')
            ->pluck('total', 'status_baca')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        return [
            'total_completed_books' => $totalCompleted,
            'total_pages_read' => $totalPages,
            'currently_reading_books' => (int) ($booksByStatus['sedang dibaca'] ?? 0),
            'books_by_status' => (object) $booksByStatus,
        ];
    }
}
