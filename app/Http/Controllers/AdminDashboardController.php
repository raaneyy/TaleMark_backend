<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    private const TABEL_PENGGUNA      = 'users';
    private const KOLOM_TANGGAL       = 'created_at';
    private const BATAS_HARI_NONAKTIF = 30; // akun dianggap tidak aktif jika > 30 hari tanpa aktivitas

    private function queryPenggunaAktif()
    {
        $query = DB::table(self::TABEL_PENGGUNA);

        if (Schema::hasColumn(self::TABEL_PENGGUNA, 'status_akun')) {
            $query->where('status_akun', 'aktif');
        } elseif (Schema::hasColumn(self::TABEL_PENGGUNA, 'is_active')) {
            $query->where('is_active', 1);
        }

        // Hitung hanya yang aktif dalam 30 hari terakhir (berdasarkan updated_at / last_login_at)
        $kolomAktivitas = Schema::hasColumn(self::TABEL_PENGGUNA, 'last_login_at')
            ? 'last_login_at'
            : (Schema::hasColumn(self::TABEL_PENGGUNA, 'updated_at') ? 'updated_at' : null);

        if ($kolomAktivitas) {
            $query->where(function ($q) use ($kolomAktivitas) {
                $q->where($kolomAktivitas, '>=', now()->subDays(self::BATAS_HARI_NONAKTIF))
                  ->orWhereNull($kolomAktivitas);
            });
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
            'membaca'  => $this->rekapWaktuMembaca(),
        ];

        $tanggalAcuan = Carbon::now()->toDateString();

        // 1. Ambil daftar pengguna asli dari tabel users (sinkron dengan status_akun & batas 30 hari)
        $punyaStatusAkun = Schema::hasColumn(self::TABEL_PENGGUNA, 'status_akun');
        $batasAktif      = now()->subDays(self::BATAS_HARI_NONAKTIF);

        $logPengguna = DB::table(self::TABEL_PENGGUNA)
            ->orderByDesc(self::KOLOM_TANGGAL)
            ->get()
            ->map(function ($u) use ($punyaStatusAkun, $batasAktif) {
                $terakhirAktif = $u->last_login_at ?? $u->updated_at ?? $u->created_at;
                $lewatBatas    = !empty($terakhirAktif) && Carbon::parse($terakhirAktif)->lt($batasAktif);

                $rawStatus = $punyaStatusAkun
                    ? strtolower(trim((string) ($u->status_akun ?? 'aktif')))
                    : 'aktif';

                if (in_array($rawStatus, ['dibanned', 'banned', 'blokir', 'diblokir'], true)) {
                    $status = 'dibanned';
                } elseif (in_array($rawStatus, ['nonaktif', 'tidak aktif', 'inactive'], true) || $lewatBatas) {
                    $status = 'nonaktif';
                } else {
                    $status = 'aktif';
                }

                $daftar = !empty($u->created_at)
                    ? Carbon::parse($u->created_at)->format('Y-m-d')
                    : Carbon::now()->format('Y-m-d');

                $login = !empty($terakhirAktif)
                    ? Carbon::parse($terakhirAktif)->format('Y-m-d H:i')
                    : $daftar . ' 00:00';

                return [
                    'nama'     => $u->name ?? 'Pengguna',
                    'username' => !empty($u->username) ? $u->username : Str::before($u->email ?? 'user', '@'),
                    'daftar'   => $daftar,
                    'login'    => $login,
                    'status'   => $status,
                ];
            })
            ->values()
            ->all();

        // 2. Ambil daftar buku asli dari tabel buku (sinkron dengan book_name, status_validasi, & leftJoin users)
        $tabelBuku = Schema::hasTable('books') ? 'books' : 'buku';
        $logBuku = DB::table($tabelBuku)
            ->leftJoin('users', $tabelBuku . '.id_user', '=', 'users.id')
            ->select($tabelBuku . '.*', 'users.name as nama_pengaju')
            ->orderByDesc($tabelBuku . '.id_buku')
            ->get()
            ->map(function ($b) use ($tanggalAcuan) {
                $tanggal = !empty($b->created_at)
                    ? Carbon::parse($b->created_at)->format('Y-m-d')
                    : (!empty($b->release_date) ? Carbon::parse($b->release_date)->format('Y-m-d') : $tanggalAcuan);

                return [
                    'judul'   => $b->book_name ?? $b->judul ?? $b->title ?? 'Tanpa Judul',
                    'penulis' => $b->author ?? $b->penulis ?? '-',
                    'genre'   => $b->genre ?? $b->kategori ?? 'Umum',
                    'pengaju' => !empty($b->nama_pengaju) ? $b->nama_pengaju : 'Admin',
                    'tanggal' => $tanggal,
                    'status'  => strtolower($b->status_validasi ?? $b->status ?? 'disetujui'),
                ];
            })
            ->values()
            ->all();

        // 3. Ambil riwayat sesi waktu membaca dari tabel timer
        $logMembaca = Schema::hasTable('timer')
            ? DB::table('timer')
                ->leftJoin('users', 'timer.id_user', '=', 'users.id')
                ->select('timer.*', 'users.name as nama_user', 'users.username', 'users.email')
                ->orderByDesc('timer.waktu_mulai')
                ->get()
                ->map(function ($t) {
                    $mulai   = !empty($t->waktu_mulai) ? Carbon::parse($t->waktu_mulai) : Carbon::now();
                    $selesai = !empty($t->waktu_selesai) ? Carbon::parse($t->waktu_selesai) : null;
                    $durasi  = (int) ($t->durasi_menit ?? 0);

                    return [
                        'nama'     => $t->nama_user ?? 'Pengguna',
                        'username' => !empty($t->username) ? $t->username : Str::before($t->email ?? 'user', '@'),
                        'durasi'   => $durasi,
                        'mulai'    => $mulai->format('Y-m-d H:i'),
                        'selesai'  => $selesai ? $selesai->format('Y-m-d H:i') : '-',
                        'status'   => $selesai ? 'selesai' : 'berlangsung',
                    ];
                })
                ->values()
                ->all()
            : [];

        // 4. Hitung distribusi 4 genre terpopuler dari tabel buku/books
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
            'logMembaca',
            'genres'
        ));
    }


     private function buatTitikPeriode(Carbon $sekarang): array
    {
        $locale = app()->getLocale() === 'en' ? 'en' : 'id';

        // 1. Tab Minggu: Senin - Minggu (7 hari)
        $minggu = [];
        $hari = $sekarang->copy()->startOfWeek(Carbon::MONDAY);
        for ($i = 0; $i < 7; $i++) {
            $minggu[] = [
                'label' => $hari->copy()->locale($locale)->isoFormat('ddd'),
                'mulai' => $hari->copy()->startOfDay(),
                'akhir' => $hari->copy()->endOfDay(),
            ];
            $hari->addDay();
        }

        // 2. Tab Bulan: 4 Minggu (Minggu 1–3 masing-masing 7 hari, Minggu 4 sampai akhir bulan)
        $bulan = [];
        $awalBulan  = $sekarang->copy()->startOfMonth();
        $akhirBulan = $sekarang->copy()->endOfMonth();
        for ($ke = 1; $ke <= 4; $ke++) {
            $mulai = $awalBulan->copy()->addDays(($ke - 1) * 7)->startOfDay();
            $akhir = ($ke === 4)
                ? $akhirBulan->copy()->endOfDay()
                : $mulai->copy()->addDays(6)->endOfDay();

            $bulan[] = [
                'label' => __('Minggu ' . $ke),
                'mulai' => $mulai,
                'akhir' => $akhir->gt($akhirBulan) ? $akhirBulan->copy() : $akhir,
            ];
        }

        // 3. Tab Tahun: Jan - Des (12 bulan)
        $tahun = [];
        for ($m = 1; $m <= 12; $m++) {
            $awal = Carbon::create($sekarang->year, $m, 1);
            $tahun[] = [
                'label' => $awal->copy()->locale($locale)->isoFormat('MMM'),
                'mulai' => $awal->copy()->startOfMonth(),
                'akhir' => $awal->copy()->endOfMonth(),
            ];
        }

        return compact('minggu', 'bulan', 'tahun');
    }

    private function rekap(callable $query): array
    {
        $sekarang = Carbon::now();
        $titik = $this->buatTitikPeriode($sekarang);

        return [
            'minggu' => $this->hitung($query, $titik['minggu'], $sekarang),
            'bulan'  => $this->hitung($query, $titik['bulan'], $sekarang),
            'tahun'  => $this->hitung($query, $titik['tahun'], $sekarang),
        ];
    }

    private function hitung(callable $query, array $titik, Carbon $sekarang): array
    {
        $labels = [];
        $data   = [];

        $tabel = $query()->from;
        $punyaKolomTanggal = Schema::hasColumn($tabel, self::KOLOM_TANGGAL);

        foreach ($titik as $t) {
            $labels[] = $t['label'];

            if ($t['mulai']->gt($sekarang)) {
                $data[] = null;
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

    private function rekapWaktuMembaca(): array
    {
        $sekarang = Carbon::now();
        $titik = $this->buatTitikPeriode($sekarang);

        return [
            'minggu' => $this->hitungDurasi($titik['minggu'], $sekarang),
            'bulan'  => $this->hitungDurasi($titik['bulan'], $sekarang),
            'tahun'  => $this->hitungDurasi($titik['tahun'], $sekarang),
        ];
    }

    private function hitungDurasi(array $titik, Carbon $sekarang): array
    {
        $labels = [];
        $data   = [];
        $punyaTabel = Schema::hasTable('timer');

        foreach ($titik as $t) {
            $labels[] = $t['label'];

            if ($t['mulai']->gt($sekarang)) {
                $data[] = null;
                continue;
            }

            if (!$punyaTabel) {
                $data[] = 0;
                continue;
            }

            $batas  = $t['akhir']->gt($sekarang) ? $sekarang : $t['akhir'];
            $data[] = (int) DB::table('timer')
                ->where('waktu_mulai', '<=', $batas)
                ->sum('durasi_menit');
        }

        return compact('labels', 'data');
    }
}
