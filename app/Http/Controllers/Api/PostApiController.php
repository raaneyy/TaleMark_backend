<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use App\Services\PostFeedService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostApiController extends Controller
{
    private function blockedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    private function formatTimeAgo($timestamp)
    {
        if (empty($timestamp)) {
            return 'Baru saja';
        }
        try {
            $waktu = Carbon::parse($timestamp);
            $selisihDetik = max(0, now()->timestamp - $waktu->timestamp);

            if ($selisihDetik < 60) {
                return 'Baru saja';
            }
            if ($selisihDetik < 3600) {
                return floor($selisihDetik / 60) . ' menit lalu';
            }
            if ($selisihDetik < 86400) {
                return floor($selisihDetik / 3600) . ' jam lalu';
            }
            $hari = (int) floor($selisihDetik / 86400);
            if ($hari === 1) {
                return 'Kemarin';
            }
            if ($hari < 7) {
                return $hari . ' hari lalu';
            }
            return $waktu->format('d M Y');
        } catch (\Throwable $e) {
            return 'Baru saja';
        }
    }

// Daftar unggahan: semua yang 'public' + yang 'privat' milik sendiri
public function index(Request $request)
{
    $user = $request->user();
    if (($user->status_akun ?? 'aktif') !== 'aktif') {
        return $this->blockedResponse();
    }

    $hasil = PostFeedService::fetchPosts($user, ['limit' => 50]);
    $blockedByMeIds = BlockHelper::getBlockedByMeIds((int) $user->id);

    // Cek apakah Feed kosong karena ada unggahan publik milik akun yang diblokir user login
    $hiddenByBlock = empty($hasil) && !empty($blockedByMeIds) && DB::table('post')
        ->join('users', 'post.id_user', '=', 'users.id')
        ->where('users.status_akun', 'aktif')
        ->where('post.post_status', 'public')
        ->where('post.disembunyikan_admin', false)
        ->whereIn('post.id_user', $blockedByMeIds)
        ->exists();

    return response()->json([
        'success' => true,
        'total' => count($hasil),
        'hidden_by_block' => $hiddenByBlock,
        'data' => $hasil,
    ]);
}

// GET /api/posts/search?q=... : mencari postingan di caption, kutipan, judul buku, atau penulis buku
    public function search(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $keyword = trim((string) $request->query('q', ''));
        if (mb_strlen($keyword) < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian minimal 2 karakter.',
            ], 422);
        }

        if (mb_strlen($keyword) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'Kata kunci pencarian maksimal 100 karakter.',
            ], 422);
        }

        $hasil = PostFeedService::fetchPosts($user, [
            'search' => $keyword,
            'limit' => 20,
        ]);

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    // Memastikan URL sampul benar-benar berasal dari domain resmi Open Library
    private function isOfficialOpenLibraryCover(?string $url): bool
    {
        $clean = trim((string) ($url ?? ''));
        if ($clean === '') {
            return false;
        }
        $parts = parse_url($clean);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        return in_array($scheme, ['http', 'https'], true)
            && $host === 'covers.openlibrary.org';
    }

    // Menolak teks yang mengandung tautan promosi/URL pada judul atau penulis
    private function containsUrl(string $text): bool
    {
        return preg_match('/(https?:\/\/|www\.)/i', $text) === 1;
    }

    private function normalizeIsbn(?string $isbn): string
    {
        return strtolower((string) preg_replace('/[^0-9Xx]/', '', (string) ($isbn ?? '')));
    }

    // Mencari kecocokan buku pada tabel katalog resmi `buku` yang sudah disetujui Admin
    private function findMatchingApprovedCatalogBook(
        ?string $isbn,
        ?string $title,
        ?string $author
    ): ?object {
        $cleanIsbn = $this->normalizeIsbn($isbn);
        $cleanTitle = mb_strtolower(trim((string) ($title ?? '')));
        $cleanAuthor = mb_strtolower(trim((string) ($author ?? '')));

        if ($cleanIsbn === '' && $cleanTitle === '') {
            return null;
        }

        $approvedBooks = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui'])
            ->select(
                'id_buku',
                'book_name',
                'author',
                'cover',
                'cover_url',
                'genre',
                'page',
                'release_date',
                'isbn',
                'synopsis',
                'format'
            )
            ->get();

        foreach ($approvedBooks as $b) {
            if ($cleanIsbn !== '' && $this->normalizeIsbn($b->isbn) === $cleanIsbn) {
                return $b;
            }
        }

        if ($cleanTitle !== '') {
            foreach ($approvedBooks as $b) {
                $bTitle = mb_strtolower(trim((string) ($b->book_name ?? '')));
                $bAuthor = mb_strtolower(trim((string) ($b->author ?? '')));
                if ($bTitle === $cleanTitle && ($cleanAuthor === '' || $bAuthor === '' || $bAuthor === $cleanAuthor)) {
                    return $b;
                }
            }
        }

        return null;
    }

    // Menentukan apakah buku di library_books memiliki asal-usul resmi (Open Library / Katalog disetujui Admin)
    private function isLibraryBookOfficial(object $row, ?object $matchedCatalog): bool
    {
        if (!empty(trim((string) ($row->open_library_key ?? '')))) {
            return true;
        }
        if ($this->isOfficialOpenLibraryCover($row->cover_url ?? null)) {
            return true;
        }
        return $matchedCatalog !== null;
    }

    // Membaca metadata publik buku dari satu baris tabel library_books secara aman
    private function extractLibraryBookMeta(object $row): array
    {
        $title = $row->title ?? $row->book_name ?? $row->judul ?? null;
        $author = $row->author ?? $row->authors ?? $row->penulis ?? null;
        $rawYear = $row->publication_year ?? $row->published_year ?? $row->year ?? $row->tahun_terbit ?? $row->published_date ?? null;

        $year = null;
        if ($rawYear !== null && trim((string) $rawYear) !== '') {
            if (preg_match('/\b(\d{4})\b/', (string) $rawYear, $m)) {
                $year = $m[1];
            }
        }

        $isbn = !empty($row->isbn) ? trim((string) $row->isbn) : null;
        $coverUrl = PostFeedService::resolveBookCoverUrl(
            $row->cover_url ?? null,
            $row->cover_image_path ?? null,
            null
        );

        return [
            'title' => ($title !== null && trim((string) $title) !== '') ? trim((string) $title) : null,
            'author' => ($author !== null && trim((string) $author) !== '') ? trim((string) $author) : null,
            'cover_url' => $coverUrl,
            'year' => $year,
            'genre' => PostFeedService::parseGenresText($row->genres ?? null),
            'total_pages' => isset($row->total_pages) ? max(0, (int) $row->total_pages) : 0,
            'isbn' => $isbn,
        ];
    }

    private function emptyBookPayload(): array
    {
        return [
            'library_book_id' => null,
            'id_buku' => null,
            'book_source' => null,
            'book_title' => null,
            'book_author' => null,
            'book_cover_url' => null,
            'book_year' => null,
            'book_page' => null,
            'book_genre' => null,
            'book_total_pages' => null,
            'book_isbn' => null,
        ];
    }

// Memvalidasi nomor halaman: wajib angka bulat positif & tidak melebihi jumlah halaman buku
    private function validateBookPage(?string $rawPage, int $totalPages): array
    {
        $pageText = trim(strip_tags((string) ($rawPage ?? '')));
        if ($pageText === '') {
            return ['value' => null];
        }

        $pageText = trim((string) preg_replace('/^(hal\.?|halaman)\s*/i', '', $pageText));
        if ($pageText === '') {
            return ['value' => null];
        }

        if (preg_match('/^\d+$/', $pageText) !== 1) {
            return [
                'error' => 'Nomor halaman harus berupa angka bulat positif (mis. 42).',
            ];
        }

        $pageNum = (int) $pageText;
        if ($pageNum < 1) {
            return ['error' => 'Nomor halaman minimal 1.'];
        }

        $maxPage = $totalPages > 0 ? $totalPages : 5000;
        if ($pageNum > $maxPage) {
            $msg = $totalPages > 0
                ? "Nomor halaman melebihi jumlah halaman buku ({$totalPages} halaman)."
                : 'Nomor halaman maksimal 5000.';
            return ['error' => $msg];
        }

        return ['value' => (string) $pageNum];
    }

    // Memvalidasi & menormalisasi input buku terkait khusus dari 3 sumber resmi (allow-list)
    private function resolveBookPayload(array $validated, int $userId): array
    {
        $source = isset($validated['book_source']) ? trim((string) $validated['book_source']) : '';
        $libraryBookId = isset($validated['library_book_id']) && $validated['library_book_id'] !== null
            ? (int) $validated['library_book_id']
            : null;
        $idBuku = isset($validated['id_buku']) && $validated['id_buku'] !== null
            ? (int) $validated['id_buku']
            : null;
        $rawTitle = isset($validated['book_title']) ? trim(strip_tags((string) $validated['book_title'])) : '';
        $rawBookPage = isset($validated['book_page']) ? (string) $validated['book_page'] : null;

        // Jika pengguna tidak menautkan buku sama sekali
        if ($source === '' && $libraryBookId === null && $idBuku === null && $rawTitle === '') {
            return ['data' => $this->emptyBookPayload()];
        }

        // Inferensi sumber bila klien lama mengirim ID tanpa book_source
        if ($source === '') {
            if ($idBuku !== null) {
                $source = 'catalog';
            } elseif ($libraryBookId !== null) {
                $source = 'library';
            }
        }

        if (!in_array($source, ['library', 'catalog', 'open_library'], true)) {
            return [
                'error' => 'Sumber buku tidak valid. Pilih buku dari Library resmi, Katalog Resmi, atau Open Library.',
            ];
        }

        // 1. Sumber Katalog Resmi (tabel `buku` yang sudah disetujui Admin)
        if ($source === 'catalog') {
            if ($idBuku === null || $idBuku <= 0) {
                return ['error' => 'ID buku katalog wajib diisi.'];
            }

            $catalogBook = DB::table('buku')
                ->where('id_buku', $idBuku)
                ->whereIn('status_validasi', ['valid', 'disetujui'])
                ->first();

            if (!$catalogBook) {
                return ['error' => 'Buku katalog tidak ditemukan atau belum disetujui Admin.'];
            }

            $catalogTotalPages = !empty($catalogBook->page) ? (int) $catalogBook->page : 0;
            $pageCheck = $this->validateBookPage($rawBookPage, $catalogTotalPages);
            if (isset($pageCheck['error'])) {
                return ['error' => $pageCheck['error']];
            }

            $year = null;
            if (!empty($catalogBook->release_date) && preg_match('/\b(\d{4})\b/', (string) $catalogBook->release_date, $ym)) {
                $year = $ym[1];
            }

            return [
                'data' => [
                    'library_book_id' => null,
                    'id_buku' => (int) $catalogBook->id_buku,
                    'book_source' => 'catalog',
                    'book_title' => mb_substr(trim((string) $catalogBook->book_name), 0, 255),
                    'book_author' => !empty($catalogBook->author) ? mb_substr(trim((string) $catalogBook->author), 0, 255) : null,
                    'book_cover_url' => PostFeedService::resolveBookCoverUrl(
                        $catalogBook->cover_url ?? null,
                        $catalogBook->cover ?? null,
                        $catalogBook->isbn ?? null
                    ),
                    'book_year' => $year,
                    'book_page' => $pageCheck['value'],
                    'book_genre' => !empty($catalogBook->genre) ? mb_substr(trim((string) $catalogBook->genre), 0, 100) : null,
                    'book_total_pages' => $catalogTotalPages > 0 ? $catalogTotalPages : null,
                    'book_isbn' => !empty($catalogBook->isbn) ? mb_substr(trim((string) $catalogBook->isbn), 0, 32) : null,
                ],
            ];
        }

        // 2. Sumber Library Milik Sendiri (wajib terverifikasi Open Library atau cocok katalog resmi)
        if ($source === 'library') {
            if ($libraryBookId === null || $libraryBookId <= 0) {
                return ['error' => 'ID buku Library wajib diisi.'];
            }

            $libBook = DB::table('library_books')
                ->where('id', $libraryBookId)
                ->where('user_id', $userId)
                ->first();

            if (!$libBook) {
                return ['error' => 'Buku yang dipilih tidak ditemukan di Library milikmu.'];
            }

            $meta = $this->extractLibraryBookMeta($libBook);
            $matchedCatalog = $this->findMatchingApprovedCatalogBook(
                $meta['isbn'],
                $meta['title'],
                $meta['author']
            );

            if (!$this->isLibraryBookOfficial($libBook, $matchedCatalog)) {
                return [
                    'error' => 'Buku manual pribadi belum terdaftar di katalog resmi dan tidak dapat ditautkan ke Feed.',
                ];
            }

            $libTotalPages = $meta['total_pages'] > 0
                ? $meta['total_pages']
                : ($matchedCatalog && !empty($matchedCatalog->page) ? (int) $matchedCatalog->page : 0);

            $pageCheck = $this->validateBookPage($rawBookPage, $libTotalPages);
            if (isset($pageCheck['error'])) {
                return ['error' => $pageCheck['error']];
            }

            $coverUrl = $meta['cover_url'];
            if ($coverUrl === null && $matchedCatalog !== null) {
                $coverUrl = PostFeedService::resolveBookCoverUrl(
                    $matchedCatalog->cover_url ?? null,
                    $matchedCatalog->cover ?? null,
                    $matchedCatalog->isbn ?? null
                );
            }

            return [
                'data' => [
                    'library_book_id' => (int) $libBook->id,
                    'id_buku' => $matchedCatalog ? (int) $matchedCatalog->id_buku : null,
                    'book_source' => 'library',
                    'book_title' => mb_substr((string) ($meta['title'] ?? 'Buku'), 0, 255),
                    'book_author' => $meta['author'] !== null ? mb_substr($meta['author'], 0, 255) : null,
                    'book_cover_url' => $coverUrl !== null ? mb_substr($coverUrl, 0, 1000) : null,
                    'book_year' => $meta['year'],
                    'book_page' => $pageCheck['value'],
                    'book_genre' => $meta['genre'] !== null ? mb_substr($meta['genre'], 0, 100) : null,
                    'book_total_pages' => $libTotalPages > 0 ? $libTotalPages : null,
                    'book_isbn' => $meta['isbn'] !== null ? mb_substr($meta['isbn'], 0, 32) : null,
                ],
            ];
        }

        // 3. Sumber Open Library API (ketat: judul valid, tanpa URL spam, sampul khusus covers.openlibrary.org)
        if (mb_strlen($rawTitle) < 2 || mb_strlen($rawTitle) > 200 || $this->containsUrl($rawTitle)) {
            return ['error' => 'Judul buku dari Open Library tidak valid.'];
        }

        $rawAuthor = isset($validated['book_author']) ? trim(strip_tags((string) $validated['book_author'])) : '';
        if ($rawAuthor !== '' && (mb_strlen($rawAuthor) > 150 || $this->containsUrl($rawAuthor))) {
            return ['error' => 'Nama penulis buku tidak valid.'];
        }

        $rawCover = isset($validated['book_cover_url']) ? trim((string) $validated['book_cover_url']) : '';
        $safeCover = $this->isOfficialOpenLibraryCover($rawCover) ? mb_substr($rawCover, 0, 1000) : null;

        $year = null;
        $rawYear = isset($validated['book_year']) ? trim((string) $validated['book_year']) : '';
        if ($rawYear !== '' && preg_match('/\b(\d{4})\b/', $rawYear, $ym)) {
            $yInt = (int) $ym[1];
            if ($yInt >= 1450 && $yInt <= ((int) now()->year + 1)) {
                $year = (string) $yInt;
            }
        }

        $rawGenre = isset($validated['book_genre']) ? trim(strip_tags((string) $validated['book_genre'])) : '';
        $cleanGenre = $rawGenre !== '' ? mb_substr($rawGenre, 0, 100) : null;

        $totalPages = isset($validated['book_total_pages']) ? (int) $validated['book_total_pages'] : 0;
        $cleanTotalPages = ($totalPages > 0 && $totalPages <= 5000) ? $totalPages : null;

        $rawIsbn = isset($validated['book_isbn']) ? preg_replace('/[^0-9Xx\-]/', '', (string) $validated['book_isbn']) : '';
        $cleanIsbn = $rawIsbn !== '' ? mb_substr($rawIsbn, 0, 32) : null;

        $matchedCatalog = $this->findMatchingApprovedCatalogBook($cleanIsbn, $rawTitle, $rawAuthor);
        $effectiveTotalPages = $cleanTotalPages
            ?? ($matchedCatalog && !empty($matchedCatalog->page) ? (int) $matchedCatalog->page : 0);

        $pageCheck = $this->validateBookPage($rawBookPage, $effectiveTotalPages);
        if (isset($pageCheck['error'])) {
            return ['error' => $pageCheck['error']];
        }

        return [
            'data' => [
                'library_book_id' => null,
                'id_buku' => $matchedCatalog ? (int) $matchedCatalog->id_buku : null,
                'book_source' => 'open_library',
                'book_title' => $rawTitle,
                'book_author' => $rawAuthor !== '' ? $rawAuthor : null,
                'book_cover_url' => $safeCover,
                'book_year' => $year,
                'book_page' => $pageCheck['value'],
                'book_genre' => $cleanGenre,
                'book_total_pages' => $effectiveTotalPages > 0 ? $effectiveTotalPages : null,
                'book_isbn' => $cleanIsbn,
            ],
        ];
    }

    // Membuat unggahan baru
    public function store(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $validated = $request->validate([
            'caption' => 'required|string|max:2000',
            'post_status' => 'nullable|in:public,privat',
            'id_kutipan' => 'nullable|integer|exists:kutipan,id_kutipan',
            'library_book_id' => 'nullable|integer|min:1',
            'id_buku' => 'nullable|integer|min:1',
            'book_source' => 'nullable|in:library,catalog,open_library',
            'book_title' => 'nullable|string|max:255',
            'book_author' => 'nullable|string|max:255',
            'book_cover_url' => 'nullable|string|max:1000',
            'book_year' => 'nullable|string|max:10',
            'book_page' => 'nullable|string|max:30',
            'book_genre' => 'nullable|string|max:100',
            'book_total_pages' => 'nullable|integer|min:0|max:20000',
            'book_isbn' => 'nullable|string|max:32',
        ]);

        $resolvedBook = $this->resolveBookPayload($validated, (int) $user->id);
        if (isset($resolvedBook['error'])) {
            return response()->json([
                'success' => false,
                'message' => $resolvedBook['error'],
            ], 422);
        }

        $bookData = $resolvedBook['data'];
        $now = now();
        $idPost = DB::table('post')->insertGetId(array_merge([
            'id_user' => $user->id,
            'id_kutipan' => $validated['id_kutipan'] ?? null,
            'post_status' => $validated['post_status'] ?? 'public',
            'caption' => trim($validated['caption']),
            'created_at' => $now,
            'update_at' => $now,
        ], $bookData));

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil dibagikan!',
            'data' => array_merge([
                'id_post' => (int) $idPost,
                'id_user' => (int) $user->id,
                'post_status' => $validated['post_status'] ?? 'public',
                'caption' => trim($validated['caption']),
            ], $bookData),
        ], 201);
    }

    // Mengubah unggahan milik sendiri
    public function update(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $post = DB::table('post')->where('id_post', $idPost)->first();
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Unggahan tidak ditemukan.',
            ], 404);
        }

        if ((int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk mengubah unggahan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'caption' => 'required|string|max:2000',
            'post_status' => 'nullable|in:public,privat',
            'clear_book' => 'nullable|boolean',
            'library_book_id' => 'nullable|integer|min:1',
            'id_buku' => 'nullable|integer|min:1',
            'book_source' => 'nullable|in:library,catalog,open_library',
            'book_title' => 'nullable|string|max:255',
            'book_author' => 'nullable|string|max:255',
            'book_cover_url' => 'nullable|string|max:1000',
            'book_year' => 'nullable|string|max:10',
            'book_page' => 'nullable|string|max:30',
            'book_genre' => 'nullable|string|max:100',
            'book_total_pages' => 'nullable|integer|min:0|max:20000',
            'book_isbn' => 'nullable|string|max:32',
        ]);

        $updatePayload = [
            'caption' => trim($validated['caption']),
            'post_status' => $validated['post_status'] ?? $post->post_status,
            'update_at' => now(),
        ];

        $hasBookField = $request->boolean('clear_book')
            || $request->exists('book_source')
            || $request->exists('library_book_id')
            || $request->exists('id_buku')
            || $request->exists('book_title')
            || $request->exists('book_author')
            || $request->exists('book_year')
            || $request->exists('book_page');

        if ($hasBookField) {
            if ($request->boolean('clear_book')) {
                $updatePayload = array_merge($updatePayload, $this->emptyBookPayload());
            } else {
                $resolvedBook = $this->resolveBookPayload($validated, (int) $user->id);
                if (isset($resolvedBook['error'])) {
                    return response()->json([
                        'success' => false,
                        'message' => $resolvedBook['error'],
                    ], 422);
                }
                $updatePayload = array_merge($updatePayload, $resolvedBook['data']);
            }
        }

        DB::table('post')
            ->where('id_post', $idPost)
            ->update($updatePayload);

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil diperbarui!',
        ]);
    }

    // Menghapus unggahan milik sendiri
    public function destroy(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $post = DB::table('post')->where('id_post', $idPost)->first();
        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Unggahan tidak ditemukan.',
            ], 404);
        }

        if ((int) $post->id_user !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin untuk menghapus unggahan ini.',
            ], 403);
        }

        DB::table('post')->where('id_post', $idPost)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Unggahan berhasil dihapus.',
        ]);
    }

    // Toggle suka / batal suka pada postingan utama
    public function toggleLike(Request $request, $idPost)
    {
     $user = $request->user();
     if (($user->status_akun ?? 'aktif') !== 'aktif') {
         return $this->blockedResponse();
     }

     $post = DB::table('post')->where('id_post', $idPost)->first();
     if (!$post || !empty($post->disembunyikan_admin) || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
       return BlockHelper::notAvailableResponse();
    }

     if ($post->post_status === 'privat' && (int) $post->id_user !== (int) $user->id) {
         return response()->json([
             'success' => false,
             'message' => 'Kamu tidak memiliki izin menyukai unggahan ini.',
         ], 403);
     }

     $existing = DB::table('post_user_likes')
         ->where('id_post', $idPost)
         ->where('id_user', $user->id)
         ->first();

     if ($existing) {
         DB::table('post_user_likes')->where('id', $existing->id)->delete();
         $liked = false;
     } else {
         DB::table('post_user_likes')->insert([
             'id_post' => (int) $idPost,
             'id_user' => $user->id,
             'created_at' => now(),
         ]);
         $liked = true;
     }

     $totalLikes = DB::table('post_user_likes')
         ->where('id_post', $idPost)
         ->count();

     return response()->json([
         'success' => true,
         'liked' => $liked,
         'likes_count' => (int) $totalLikes,
     ]);
 }
 // POST /api/posts/{idPost}/save : toggle simpan / batal simpan kutipan
    public function toggleSave(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $postId = (int) $idPost;
        if ($postId <= 0) {
            return BlockHelper::notAvailableResponse();
        }

        $post = DB::table('post')
            ->join('users', 'post.id_user', '=', 'users.id')
            ->where('post.id_post', $postId)
            ->select(
                'post.id_post',
                'post.id_user',
                'post.post_status',
                'post.disembunyikan_admin',
                'users.status_akun as author_status'
            )
            ->first();

        // Respon 404 seragam jika postingan tidak ada, penulis nonaktif, disembunyikan admin,
        // terblokir dua arah, atau berstatus privat milik orang lain
        if (
            !$post ||
            ($post->author_status ?? 'aktif') !== 'aktif' ||
            !empty($post->disembunyikan_admin) ||
            BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user) ||
            ($post->post_status === 'privat' && (int) $post->id_user !== (int) $user->id)
        ) {
            return BlockHelper::notAvailableResponse();
        }

        // Hapus dulu jika sudah tersimpan; jika belum ada, simpan secara aman dari ketukan ganda
        $deleted = DB::table('post_saves')
            ->where('id_post', $postId)
            ->where('id_user', $user->id)
            ->delete();

        if ($deleted > 0) {
            $saved = false;
        } else {
            DB::table('post_saves')->insertOrIgnore([
                'id_post' => $postId,
                'id_user' => $user->id,
                'created_at' => now(),
            ]);
            $saved = true;
        }

        return response()->json([
            'success' => true,
            'saved' => $saved,
            'message' => $saved
                ? 'Kutipan berhasil disimpan.'
                : 'Kutipan dihapus dari tersimpan.',
        ]);
    }

    // GET /api/saved-posts : mengambil daftar kutipan yang disimpan pengguna login
    public function savedPosts(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $hasil = PostFeedService::fetchPosts($user, [
            'saved_only' => true,
            'limit' => 50,
        ]);

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }


    // GET /api/posts/my-books : daftar buku Library milik sendiri (buku manual pribadi ditandai nonaktif)
    public function myLibraryBooks(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $rows = DB::table('library_books')
            ->where('user_id', $user->id)
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        // Ambil katalog resmi sekali saja untuk pencocokan cepat
        $approvedBooks = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui'])
            ->select('id_buku', 'book_name', 'author', 'cover', 'cover_url', 'isbn')
            ->get();

        $byIsbn = [];
        $byTitleAuthor = [];
        $byTitleOnly = [];
        foreach ($approvedBooks as $ab) {
            $normIsbn = $this->normalizeIsbn($ab->isbn);
            if ($normIsbn !== '') {
                $byIsbn[$normIsbn] = $ab;
            }
            $t = mb_strtolower(trim((string) ($ab->book_name ?? '')));
            $a = mb_strtolower(trim((string) ($ab->author ?? '')));
            if ($t !== '') {
                $byTitleAuthor[$t . '|' . $a] = $ab;
                if (!isset($byTitleOnly[$t])) {
                    $byTitleOnly[$t] = $ab;
                }
            }
        }

        $selectableList = [];
        $disabledList = [];

        foreach ($rows as $row) {
            $meta = $this->extractLibraryBookMeta($row);
            if ($meta['title'] === null) {
                continue;
            }

            $matchedCatalog = null;
            $normIsbn = $this->normalizeIsbn($meta['isbn']);
            if ($normIsbn !== '' && isset($byIsbn[$normIsbn])) {
                $matchedCatalog = $byIsbn[$normIsbn];
            } else {
                $t = mb_strtolower($meta['title']);
                $a = mb_strtolower((string) ($meta['author'] ?? ''));
                if (isset($byTitleAuthor[$t . '|' . $a])) {
                    $matchedCatalog = $byTitleAuthor[$t . '|' . $a];
                } elseif ($a === '' && isset($byTitleOnly[$t])) {
                    $matchedCatalog = $byTitleOnly[$t];
                }
            }

            $isSelectable = $this->isLibraryBookOfficial($row, $matchedCatalog);
            $coverUrl = $meta['cover_url'];
            if ($coverUrl === null && $matchedCatalog !== null) {
                $coverUrl = PostFeedService::resolveBookCoverUrl(
                    $matchedCatalog->cover_url ?? null,
                    $matchedCatalog->cover ?? null,
                    $matchedCatalog->isbn ?? null
                );
            }

            $item = [
                'id' => (int) $row->id,
                'id_buku' => $matchedCatalog ? (int) $matchedCatalog->id_buku : null,
                'source' => 'library',
                'title' => $meta['title'],
                'author' => $meta['author'] ?? '',
                'cover_url' => $coverUrl,
                'year' => $meta['year'],
                'genre' => $meta['genre'],
                'total_pages' => $meta['total_pages'],
                'isbn' => $meta['isbn'],
                'is_selectable' => $isSelectable,
                'disabled_reason' => $isSelectable
                    ? null
                    : 'Buku pribadi · belum terdaftar di katalog resmi',
            ];

            if ($isSelectable) {
                $selectableList[] = $item;
            } else {
                $disabledList[] = $item;
            }
        }

        $hasil = array_merge($selectableList, $disabledList);

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    // GET /api/posts/catalog-books?search=... : daftar buku resmi di tabel `buku` yang disetujui Admin
    public function catalogBooks(Request $request)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        $keyword = trim((string) $request->query('search', ''));
        $query = DB::table('buku')
            ->whereIn('status_validasi', ['valid', 'disetujui']);

        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $pattern = '%' . $escaped . '%';
            $query->where(function ($q) use ($pattern) {
                $q->where('book_name', 'like', $pattern)
                    ->orWhere('author', 'like', $pattern)
                    ->orWhere('isbn', 'like', $pattern);
            });
        }

        $rows = $query->orderByDesc('id_buku')->limit(50)->get();
        $bookIds = $rows->pluck('id_buku')->all();

        $ratingMap = [];
        if (!empty($bookIds)) {
            $ratings = DB::table('review')
                ->whereIn('id_buku', $bookIds)
                ->select('id_buku', DB::raw('AVG(rating) as avg_rating'))
                ->groupBy('id_buku')
                ->get();

            foreach ($ratings as $r) {
                $ratingMap[(int) $r->id_buku] = round((float) $r->avg_rating, 1);
            }
        }

        $hasil = [];
        foreach ($rows as $b) {
            $year = null;
            if (!empty($b->release_date) && preg_match('/\b(\d{4})\b/', (string) $b->release_date, $ym)) {
                $year = $ym[1];
            }

            $hasil[] = [
                'id_buku' => (int) $b->id_buku,
                'source' => 'catalog',
                'title' => $b->book_name ?? 'Tanpa Judul',
                'author' => $b->author ?? '',
                'genre' => $b->genre ?? '',
                'year' => $year,
                'total_pages' => (int) ($b->page ?? 0),
                'isbn' => $b->isbn,
                'description' => $b->synopsis ?? '',
                'cover_url' => PostFeedService::resolveBookCoverUrl(
                    $b->cover_url ?? null,
                    $b->cover ?? null,
                    $b->isbn ?? null
                ),
                'rating' => $ratingMap[(int) $b->id_buku] ?? 0.0,
            ];
        }

        return response()->json([
            'success' => true,
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }
}
