<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBukuRequest;
use App\Models\Buku;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class AdminBukuController extends Controller
{
    /**
     * Menampilkan halaman Validasi & Tambah Buku Manual dari tabel `buku`.
     */
    public function index(): View
    {
        $countsRow = DB::table('buku')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status_validasi = 'menunggu' THEN 1 ELSE 0 END) as menunggu")
            ->selectRaw("SUM(CASE WHEN status_validasi = 'valid' THEN 1 ELSE 0 END) as disetujui")
            ->first();

        $counts = [
            'semua' => (int) ($countsRow->total ?? 0),
            'menunggu' => (int) ($countsRow->menunggu ?? 0),
            'disetujui' => (int) ($countsRow->disetujui ?? 0),
        ];

        $bukuPaginator = DB::table('buku')
            ->leftJoin('user', 'buku.id_user', '=', 'user.id_user')
            ->leftJoin('users as submitter', 'buku.submitted_by_user_id', '=', 'submitter.id')
            ->leftJoin('admin', 'buku.id_admin', '=', 'admin.id_admin')
            ->select([
                'buku.*',
                'user.name as pengaju_user',
                'submitter.name as pengaju_submitter',
                'admin.nama as pengaju_admin_nama',
                'admin.username as pengaju_admin_username',
            ])
            ->orderByDesc('buku.id_buku')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (object $row): array => $this->formatBukuCard($row));

        return view('admin.validasi-buku', [
            'bukuPengajuan' => $bukuPaginator,
            'counts' => $counts,
            'kategoriList' => Buku::KATEGORI_LIST,
            'formatList' => Buku::FORMAT_LIST,
        ]);
    }

    /**
     * Menyimpan buku baru yang ditambahkan secara manual oleh admin ke katalog.
     */
    public function store(StoreBukuRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $coverPath = null;

        if ($request->hasFile('sampul')) {
            $coverPath = $request->file('sampul')->store('books', 'public');
        }

        $releaseDate = ! empty($validated['tahun_terbit'])
            ? sprintf('%04d-01-01', (int) $validated['tahun_terbit'])
            : null;

        try {
            $buku = Buku::create([
                'id_user' => null,
                'id_admin' => (int) $request->session()->get('admin_id'),
                'book_name' => $validated['judul'],
                'author' => $validated['penulis'],
                'publisher' => $validated['penerbit'],
                'isbn' => $validated['isbn'],
                'genre' => $validated['kategori'],
                'format' => $validated['format'],
                'page' => $validated['halaman'] ?? null,
                'release_date' => $releaseDate,
                'synopsis' => $validated['sinopsis'] ?? null,
                'cover' => $coverPath,
                'status_validasi' => Buku::STATUS_VALID,
            ]);
        } catch (Throwable $e) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $e;
        }

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', "“{$buku->book_name}” berhasil ditambahkan ke katalog.")
            ->with('buku_baru_id', $buku->id_buku);
    }

    /**
     * Memformat baris tabel `buku` menjadi struktur kartu untuk view validasi buku.
     *
     * @return array<string, mixed>
     */
    private function formatBukuCard(object $row): array
    {
        $statusDb = $row->status_validasi ?? Buku::STATUS_MENUNGGU;
        $statusView = $statusDb === Buku::STATUS_VALID ? 'disetujui' : $statusDb;
        $isManualAdmin = empty($row->id_user) && empty($row->submitted_by_user_id) && ! empty($row->id_admin);

        $badge = match ($statusDb) {
            Buku::STATUS_VALID => $isManualAdmin ? 'DITAMBAHKAN ADMIN' : 'DISETUJUI',
            Buku::STATUS_DITOLAK => 'DITOLAK',
            default => 'MENUNGGU VERIFIKASI',
        };

        $format = $row->format ?: 'Paperback';
        $chipFormat = ($format === 'Paperback' && ! empty($row->page))
            ? $row->page.' H'
            : $format;

        $pengaju = 'Admin (manual)';
        if (! empty($row->pengaju_submitter)) {
            $pengaju = $row->pengaju_submitter;
        } elseif (! empty($row->pengaju_user)) {
            $pengaju = $row->pengaju_user;
        } elseif (! empty($row->pengaju_admin_nama) || ! empty($row->pengaju_admin_username)) {
            $adminName = $row->pengaju_admin_nama ?: $row->pengaju_admin_username;
            $pengaju = $isManualAdmin ? "{$adminName} (manual)" : $adminName;
        }

        $tanggalSource = $row->created_at ?? $row->release_date ?? null;
        $tanggal = $tanggalSource
            ? Carbon::parse($tanggalSource)->locale('id')->translatedFormat('d M Y')
            : '-';

        $sampulUrl = null;
        if (! empty($row->cover)) {
            $sampulUrl = str_starts_with($row->cover, 'images/')
                ? asset($row->cover)
                : asset('storage/'.$row->cover);
        }

        return [
            'id' => $row->id_buku,
            'judul' => $row->book_name,
            'penulis' => $row->author,
            'kategori' => $row->genre ?: 'Umum',
            'penerbit' => $row->publisher ?: '-',
            'format' => $chipFormat,
            'sampul_url' => $sampulUrl,
            'isbn' => $row->isbn ?: '-',
            'pengaju' => $pengaju,
            'tanggal' => $tanggal,
            'status' => $statusView,
            'badge' => $badge,
            'is_approved' => $statusDb === Buku::STATUS_VALID,
            'is_rejected' => $statusDb === Buku::STATUS_DITOLAK,
        ];
    }
}
