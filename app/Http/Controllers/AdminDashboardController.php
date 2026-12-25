<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    private const TABEL_PENGGUNA = 'users';
    private const KOLOM_TANGGAL  = 'created_at';

    private function queryPenggunaAktif()
    {
        $query = DB::table(self::TABEL_PENGGUNA);

        // Hanya filter is_active jika kolomnya memang ada di tabel users
        if (Schema::hasColumn(self::TABEL_PENGGUNA, 'is_active')) {
            $query->where('is_active', 1);
        }

        return $query;
    }

    private function queryBuku()
    {
        $tabelBuku = Schema::hasTable('books') ? 'books' : 'buku';
        return DB::table($tabelBuku);
    }

     public function index()
    {
        $statistik = [
            'pengguna' => $this->rekap(fn () => $this->queryPenggunaAktif()),
            'buku'     => $this->rekap(fn () => $this->queryBuku()),
        ];

        $tanggalAcuan = Carbon::now()->toDateString();

        // 1. Ambil daftar pengguna asli dari tabel users
        $punyaIsActive = Schema::hasColumn(self::TABEL_PENGGUNA, 'is_active');
        $punyaStatus   = Schema::hasColumn(self::TABEL_PENGGUNA, 'status');

        $logPengguna = DB::table(self::TABEL_PENGGUNA)
            ->orderByDesc(self::KOLOM_TANGGAL)
            ->get()
            ->map(function ($u) use ($punyaIsActive, $punyaStatus) {
                if ($punyaStatus && !empty($u->status)) {
                    $status = strtolower($u->status);
                } elseif ($punyaIsActive) {
                    $status = ((int) ($u->is_active ?? 1) === 1) ? 'aktif' : 'nonaktif';
                } else {
                    $status = 'aktif';
                }

                $daftar = !empty($u->created_at)
                    ? Carbon::parse($u->created_at)->format('Y-m-d')
                    : Carbon::now()->format('Y-m-d');

                $login = !empty($u->updated_at)
                    ? Carbon::parse($u->updated_at)->format('Y-m-d H:i')
                    : $daftar . ' 00:00';

                return [
                    'nama'     => $u->name ?? 'Pengguna',
                    'username' => Str::before($u->email ?? 'user', '@'),
                    'daftar'   => $daftar,
                    'login'    => $login,
                    'status'   => $status,
                ];
            })
            ->values()
            ->all();

        // 2. Ambil daftar buku asli dari tabel buku/books
        $tabelBuku = Schema::hasTable('books') ? 'books' : 'buku';
        $logBuku = DB::table($tabelBuku)
            ->get()
            ->map(function ($b) use ($tanggalAcuan) {
                $tanggal = !empty($b->created_at)
                    ? Carbon::parse($b->created_at)->format('Y-m-d')
                    : $tanggalAcuan;

                return [
                    'judul'   => $b->judul ?? $b->title ?? 'Tanpa Judul',
                    'penulis' => $b->penulis ?? $b->author ?? '-',
                    'genre'   => $b->genre ?? $b->kategori ?? 'Umum',
                    'pengaju' => $b->pengaju ?? 'admin',
                    'tanggal' => $tanggal,
                    'status'  => strtolower($b->status ?? 'disetujui'),
                ];
            })
            ->values()
            ->all();

        // 3. Hitung distribusi 4 genre terpopuler dari tabel buku/books
        $kolomGenre = collect(['genre', 'kategori', 'category'])
            ->first(fn ($col) => Schema::hasColumn($tabelBuku, $col));

        $totalSemuaBuku = DB::table($tabelBuku)->count();
        $warnaGenre     = ['#111111', '#555555', '#999999', '#cccccc'];

        if ($kolomGenre && $totalSemuaBuku > 0) {
            $topGenres = DB::table($tabelBuku)
                ->select($kolomGenre . ' as nama_genre', DB::raw('COUNT(*) as total'))
                ->whereNotNull($kolomGenre)
                ->where($kolomGenre, '!=', '')
                ->groupBy($kolomGenre)
                ->orderByDesc('total')
                ->limit(4)
                ->get();

            $genres = $topGenres->values()->map(function ($item, $index) use ($totalSemuaBuku, $warnaGenre) {
                return [
                    'name'  => $item->nama_genre,
                    'count' => number_format($item->total, 0, ',', '.'),
                    'pct'   => (int) round(($item->total / $totalSemuaBuku) * 100),
                    'color' => $warnaGenre[$index] ?? '#cccccc',
                ];
            })->all();
        } else {
            $genres = [];
        }

        return view('admin.dashboard', compact(
            'statistik',
            'tanggalAcuan',
            'logPengguna',
            'logBuku',
            'genres'
        ));

    }

    /**
     * Membuat rekap total (kumulatif) untuk minggu, bulan, dan tahun berjalan.
     * Titik yang belum terjadi (tanggal di masa depan) diisi null
     * supaya garis berhenti di hari ini.
     */
    private function rekap(callable $query): array
    {
        $sekarang = Carbon::now();

        // --- Minggu ini: Senin s/d Minggu ---
        $minggu = [];
        $hari = $sekarang->copy()->startOfWeek(Carbon::MONDAY);
        for ($i = 0; $i < 7; $i++) {
            $minggu[] = [
                'label' => $hari->locale('id')->isoFormat('ddd'),       // Sen, Sel, ...
                'mulai' => $hari->copy()->startOfDay(),
                'akhir' => $hari->copy()->endOfDay(),
            ];
            $hari->addDay();
        }

        // --- Bulan ini: per 7 hari (Minggu 1, Minggu 2, ...) ---
        $bulan = [];
        $awalBulan  = $sekarang->copy()->startOfMonth();
        $akhirBulan = $sekarang->copy()->endOfMonth();
        $ke = 1;
        for ($mulai = $awalBulan->copy(); $mulai->lte($akhirBulan); $mulai->addDays(7)) {
            $akhir = $mulai->copy()->addDays(6)->endOfDay();
            $bulan[] = [
                'label' => 'Minggu ' . $ke++,
                'mulai' => $mulai->copy(),
                'akhir' => $akhir->gt($akhirBulan) ? $akhirBulan->copy() : $akhir,
            ];
        }

        // --- Tahun ini: Januari s/d Desember ---
        $tahun = [];
        for ($m = 1; $m <= 12; $m++) {
            $awal = Carbon::create($sekarang->year, $m, 1);
            $tahun[] = [
                'label' => $awal->locale('id')->isoFormat('MMM'),       // Jan, Feb, ...
                'mulai' => $awal->copy()->startOfMonth(),
                'akhir' => $awal->copy()->endOfMonth(),
            ];
        }

        return [
            'minggu' => $this->hitung($query, $minggu, $sekarang),
            'bulan'  => $this->hitung($query, $bulan, $sekarang),
            'tahun'  => $this->hitung($query, $tahun, $sekarang),
        ];
    }

    /**
     * Hitung total data sampai akhir tiap titik.
     */
   private function hitung(callable $query, array $titik, Carbon $sekarang): array
{
    $labels = [];
    $data   = [];

    $tabel = $query()->from;
    $punyaKolomTanggal = Schema::hasColumn($tabel, self::KOLOM_TANGGAL);

    foreach ($titik as $t) {
        $labels[] = $t['label'];

        if ($t['mulai']->gt($sekarang)) {
            $data[] = null; // belum terjadi
            continue;
        }

        if ($punyaKolomTanggal) {
            $batas  = $t['akhir']->gt($sekarang) ? $sekarang : $t['akhir'];
            $data[] = $query()->where(self::KOLOM_TANGGAL, '<=', $batas)->count();
        } else {
            $data[] = $query()->count();
        }
    }

    return compact('labels', 'data');
}
}