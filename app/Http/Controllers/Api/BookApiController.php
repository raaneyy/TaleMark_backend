<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookApiController extends Controller
{
    /**
     * F009: Mengambil daftar buku & memfilter berdasarkan genre, negara, dan tahun
     */
    public function index(Request $request)
    {
        // 1. Ambil hanya buku dengan status_validasi = 'valid'
        $query = DB::table('buku')
            ->where('status_validasi', 'valid');

        // 2. Filter berdasarkan GENRE
        if ($request->filled('genre') && $request->genre !== 'All') {
            $query->where('genre', 'LIKE', '%' . $request->genre . '%');
        }

        // 3. Filter berdasarkan NEGARA (country)
        if ($request->filled('country') && $request->country !== 'All') {
            $query->where('country', $request->country);
        }

        // 4. Filter berdasarkan TAHUN TERBIT (dari kolom release_date)
        if ($request->filled('year') && $request->year !== 'All') {
            $query->whereYear('release_date', $request->year);
        }

        // 5. Pencarian kata kunci pada book_name atau author
        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('book_name', 'LIKE', '%' . $keyword . '%')
                  ->orWhere('author', 'LIKE', '%' . $keyword . '%');
            });
        }

        $books = $query->orderBy('id_buku', 'desc')->get();

        // Sesuaikan kunci JSON dengan nama kolom asli tabel 'buku'
        $hasil = [];
        foreach ($books as $item) {
            $avgRating = DB::table('review')
                ->where('id_buku', $item->id_buku)
                ->avg('rating');

            $hasil[] = [
                'id_buku' => $item->id_buku,
                'book_name' => $item->book_name,
                'author' => $item->author ?? 'Penulis Tidak Diketahui',
                'genre' => $item->genre ?? '-',
                'country' => $item->country ?? '-',
                'release_date' => $item->release_date,
                'tahun' => $item->release_date ? date('Y', strtotime($item->release_date)) : '-',
                'synopsis' => $item->synopsis ?? '',
                'page' => $item->page ?? 0,
                'isbn' => $item->isbn,
                'cover_url' => !empty($item->isbn)
                    ? 'https://covers.openlibrary.org/b/isbn/' . preg_replace('/[^0-9Xx]/', '', $item->isbn) . '-M.jpg?default=false'
                    : null,
                'rating' => $avgRating ? round((float) $avgRating, 1) : 0.0,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar buku berhasil dimuat',
            'total' => count($hasil),
            'data' => $hasil,
        ]);
    }

    /**
     * Mengambil daftar unik Genre, Negara, dan Tahun dari tabel buku
     * untuk mengisi pilihan filter di aplikasi Flutter
     */
    public function filterOptions()
    {
        $genres = DB::table('buku')
            ->where('status_validasi', 'valid')
            ->whereNotNull('genre')
            ->distinct()
            ->pluck('genre');

        $countries = DB::table('buku')
            ->where('status_validasi', 'valid')
            ->whereNotNull('country')
            ->distinct()
            ->pluck('country');

        $years = DB::table('buku')
            ->where('status_validasi', 'valid')
            ->whereNotNull('release_date')
            ->selectRaw('YEAR(release_date) as tahun')
            ->distinct()
            ->orderBy('tahun', 'desc')
            ->pluck('tahun');

        return response()->json([
            'success' => true,
            'genres' => $genres,
            'countries' => $countries,
            'years' => $years,
        ]);
    }
}
