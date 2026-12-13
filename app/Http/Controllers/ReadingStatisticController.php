<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller API untuk statistik membaca pengguna aplikasi TaleMark.
 * Menghitung ringkasan mingguan, bulanan, tahunan, total, dan streak berdasarkan tabel:
 * - `statistik_user` (id_statistik_user, id_user, page_total, book_total, date)
 * - `streak` (id_streak, id_user, longest_streak, current_streak, last_read_date, update_at)
 * - `library_books` (id, user_id, title, author, genres, status, created_at, updated_at)
 * - `review` (id_review, id_user, id_buku, rating, review, created_at)
 */
class ReadingStatisticController extends Controller
{
    private const TABEL_LIBRARY_BOOKS = 'library_books';

    private const TABEL_REVIEW = 'review';

    private const TABEL_STREAK = 'streak';

    private const TABEL_STATISTIK_USER = 'statistik_user';

    /**
     * Mengambil statistik membaca pengguna (ringkasan mingguan, bulanan, tahunan, total, streak, dan preferensi bacaan).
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
        $yearlySummary = $this->getYearlySummary($userId, $now);
        $streakData = $this->getStreakData($userId, $now);
        $allTimeSummary = $this->getAllTimeSummary($userId);
        $genrePreferences = $this->getGenrePreferences($userId);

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
                'yearly' => $yearlySummary,
                'all_time' => $allTimeSummary,
                'genre_preferences' => $genrePreferences,
            ],
        ], 200);
    }

    /**
     * Hitung ringkasan membaca 7 hari terakhir dari tabel `statistik_user` dan `review`.
     *
     * @return array{label: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float, book_reviews: int}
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
            'book_reviews' => $this->countReviews($userId, $startDate, $endDate),
        ];
    }

    /**
     * Hitung ringkasan membaca bulan berjalan dari tabel `statistik_user` dan `review`.
     *
     * @return array{label: string, month_name: string, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float, book_reviews: int}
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
            'book_reviews' => $this->countReviews($userId, $startOfMonth, $endOfMonth),
        ];
    }

    /**
     * Hitung ringkasan membaca tahun berjalan dari tabel `statistik_user` dan `review`.
     *
     * @return array{label: string, year: int, start_date: string, end_date: string, completed_books: int, total_pages_read: int, average_pages_per_day: float, book_reviews: int}
     */
    private function getYearlySummary(int $userId, Carbon $now): array
    {
        $startOfYear = $now->copy()->startOfYear()->toDateString();
        $endOfYear = $now->copy()->endOfYear()->toDateString();

        $summary = DB::table(self::TABEL_STATISTIK_USER)
            ->where('id_user', $userId)
            ->whereDate('date', '>=', $startOfYear)
            ->whereDate('date', '<=', $endOfYear)
            ->selectRaw('COALESCE(SUM(book_total), 0) as total_books, COALESCE(SUM(page_total), 0) as total_pages')
            ->first();

        $completedBooks = (int) ($summary->total_books ?? 0);
        $totalPagesRead = (int) ($summary->total_pages ?? 0);
        $daysInYear = $now->daysInYear ?: 365;

        return [
            'label' => 'Tahun Ini',
            'year' => $now->year,
            'start_date' => $startOfYear,
            'end_date' => $endOfYear,
            'completed_books' => $completedBooks,
            'total_pages_read' => $totalPagesRead,
            'average_pages_per_day' => round($totalPagesRead / $daysInYear, 1),
            'book_reviews' => $this->countReviews($userId, $startOfYear, $endOfYear),
        ];
    }

    /**
     * Mengambil informasi streak membaca dari tabel `streak`
     * dan aktivitas 7 hari terakhir dari `statistik_user` (page_total >= target harian).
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

        // Streak mati kalau sudah MAX_MISSED_DAYS hari berturut-turut tidak menyala
        if ($lastReadDate === null) {
            $currentStreak = 0;
        } else {
            $gapDays = (int) abs(
                Carbon::parse($lastReadDate)->startOfDay()
                    ->diffInDays($now->copy()->startOfDay())
            );

            if ($gapDays - 1 >= \App\Services\ReadingActivityRecorder::MAX_MISSED_DAYS) {
                $currentStreak = 0;
            }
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
                'active' => ($pagesByDate[$dayDateString] ?? 0) >= \App\Services\ReadingActivityRecorder::DAILY_TARGET,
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
     * Hitung statistik kumulatif keseluruhan dari `statistik_user`, `review`, dan jumlah buku per `status` dari `library_books`.
     *
     * @return array{total_completed_books: int, total_pages_read: int, currently_reading_books: int, books_by_status: object, book_reviews: int}
     */
    private function getAllTimeSummary(int $userId): array
    {
        $totals = DB::table(self::TABEL_STATISTIK_USER)
            ->where('id_user', $userId)
            ->selectRaw('COALESCE(SUM(book_total), 0) as total_books, COALESCE(SUM(page_total), 0) as total_pages')
            ->first();

        $totalCompleted = (int) ($totals->total_books ?? 0);
        $totalPages = (int) ($totals->total_pages ?? 0);

        $booksByStatus = DB::table(self::TABEL_LIBRARY_BOOKS)
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->where('user_id', $userId)
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        return [
            'total_completed_books' => $totalCompleted,
            'total_pages_read' => $totalPages,
            'currently_reading_books' => (int) ($booksByStatus['Sedang Dibaca'] ?? 0),
            'books_by_status' => (object) $booksByStatus,
            'book_reviews' => $this->countReviews($userId),
        ];
    }

    /**
     * Hitung jumlah review milik user pada rentang tanggal `created_at` tertentu.
     */
    private function countReviews(int $userId, ?string $startDate = null, ?string $endDate = null): int
    {
        $query = DB::table(self::TABEL_REVIEW)
            ->where('id_user', $userId);

        if ($startDate !== null) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        return (int) $query->count();
    }

    /**
     * Menghitung preferensi genre bacaan dari kolom `genres` pada `library_books` milik user.
     *
     * @return array<int, array{name: string, books: int, percent: int}>
     */
    private function getGenrePreferences(int $userId): array
    {
        $rawGenresList = DB::table(self::TABEL_LIBRARY_BOOKS)
            ->where('user_id', $userId)
            ->pluck('genres');

        $genreCounts = [];

        foreach ($rawGenresList as $rawGenres) {
            if ($rawGenres === null || $rawGenres === '') {
                continue;
            }

            $decoded = is_array($rawGenres)
                ? $rawGenres
                : json_decode((string) $rawGenres, true);

            if (! is_array($decoded)) {
                continue;
            }

            $bookGenres = [];

            foreach ($decoded as $genre) {
                if (! is_string($genre)) {
                    continue;
                }

                $normalized = mb_strtolower(trim($genre), 'UTF-8');

                if ($normalized === '' || $normalized === 'buku') {
                    continue;
                }

                $bookGenres[$normalized] = true;
            }

            foreach (array_keys($bookGenres) as $genreKey) {
                $genreCounts[$genreKey] = ($genreCounts[$genreKey] ?? 0) + 1;
            }
        }

        if ($genreCounts === []) {
            return [];
        }

        uksort($genreCounts, function (string $a, string $b) use ($genreCounts): int {
            if ($genreCounts[$a] !== $genreCounts[$b]) {
                return $genreCounts[$b] <=> $genreCounts[$a];
            }

            return strcmp($a, $b);
        });

        $totalOccurrences = array_sum($genreCounts);
        $topGenres = array_slice($genreCounts, 0, 3, true);
        $remainingGenres = array_slice($genreCounts, 3, null, true);

        $items = [];

        foreach ($topGenres as $genreKey => $count) {
            $items[] = [
                'name' => mb_convert_case($genreKey, MB_CASE_TITLE, 'UTF-8'),
                'books' => $count,
                'percent' => (int) round(($count / $totalOccurrences) * 100),
            ];
        }

        if ($remainingGenres !== []) {
            $otherBooks = array_sum($remainingGenres);
            $items[] = [
                'name' => 'Lainnya',
                'books' => $otherBooks,
                'percent' => (int) round(($otherBooks / $totalOccurrences) * 100),
            ];
        }

        $percentDiff = 100 - array_sum(array_column($items, 'percent'));
        if ($percentDiff !== 0) {
            $largestIndex = 0;
            foreach ($items as $index => $item) {
                if ($item['books'] > $items[$largestIndex]['books']) {
                    $largestIndex = $index;
                }
            }

            $items[$largestIndex]['percent'] += $percentDiff;
        }

        return $items;
    }
}
