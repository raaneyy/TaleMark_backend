<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OpenLibraryService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class BookSearchController extends Controller
{
    public function __invoke(Request $request, OpenLibraryService $openLibrary): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:1', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ], [
            'q.required' => 'Kata kunci pencarian wajib diisi.',
            'q.string' => 'Kata kunci pencarian harus berupa teks.',
            'q.max' => 'Kata kunci pencarian maksimal 255 karakter.',
            'page.integer' => 'Halaman harus berupa angka.',
            'page.min' => 'Halaman minimal 1.',
            'per_page.integer' => 'Jumlah hasil per halaman harus berupa angka.',
            'per_page.min' => 'Jumlah hasil per halaman minimal 1.',
            'per_page.max' => 'Jumlah hasil per halaman maksimal 100.',
        ]);

        try {
            $results = $openLibrary->search(
                $validated['q'],
                (int) ($validated['page'] ?? 1),
                (int) ($validated['per_page'] ?? 20),
            );
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            Log::warning('Open Library book search failed.', [
                'exception' => $exception,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Layanan pencarian buku sedang tidak tersedia.',
            ], 502);
        }

        return response()->json([
            'success' => true,
            ...$results,
        ]);
    }
}
