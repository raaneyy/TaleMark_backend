<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $idUser = $request->user()->id_user;
        $limit = 10;

        $inLibrary = DB::table('library')->where('id_user', $idUser)->pluck('id_buku');

        $likedBookIds = DB::table('library')
            ->where('id_user', $idUser)
            ->whereIn('status_baca', ['sudah', 'sedang dibaca'])
            ->pluck('id_buku')
            ->merge(
                DB::table('review')
                    ->where('id_user', $idUser)
                    ->where('rating', '>=', 4)
                    ->pluck('id_buku')
            )
            ->unique();

        $topGenres = DB::table('buku')
            ->whereIn('id_buku', $likedBookIds)
            ->whereNotNull('genre')
            ->select('genre', DB::raw('COUNT(*) as total'))
            ->groupBy('genre')
            ->orderByDesc('total')
            ->limit(3)
            ->pluck('genre');

        $base = function () use ($inLibrary) {
            return DB::table('buku')
                ->leftJoin('library', 'library.id_buku', '=', 'buku.id_buku')
                ->where('buku.status_validasi', 'valid')
                ->whereNotIn('buku.id_buku', $inLibrary)
                ->select(
                    'buku.id_buku',
                    'buku.book_name',
                    'buku.author',
                    'buku.genre',
                    'buku.cover',
                    'buku.synopsis',
                    DB::raw('COUNT(library.id_library) as popularitas')
                )
                ->groupBy('buku.id_buku')
                ->orderByDesc('popularitas');
        };

        $recommendations = collect();

        if ($topGenres->isNotEmpty()) {
            $recommendations = $base()
                ->whereIn('buku.genre', $topGenres)
                ->limit($limit)
                ->get();
        }

        if ($recommendations->count() < $limit) {
            $fill = $base()
                ->whereNotIn('buku.id_buku', $recommendations->pluck('id_buku'))
                ->limit($limit - $recommendations->count())
                ->get();
            $recommendations = $recommendations->concat($fill);
        }

        return response()->json([
            'success' => true,
            'data' => $recommendations->values(),
        ]);
    }
}