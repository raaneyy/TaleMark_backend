<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminLaporanAkunController extends Controller
{
    public function index()
    {
        // Otomatis buka blokir akun yang durasi ban sementaranya sudah lewat
        if (Schema::hasColumn('users', 'status_akun') && Schema::hasColumn('users', 'banned_until')) {
            DB::table('users')
                ->where('status_akun', 'diblokir')
                ->whereNotNull('banned_until')
                ->where('banned_until', '<=', now())
                ->update([
                    'status_akun'  => 'aktif',
                    'banned_until' => null,
                    'updated_at'   => now(),
                ]);
        }

        $rows = DB::table('laporan')
            ->leftJoin('users', 'laporan.id_user', '=', 'users.id')
            ->leftJoin('post', 'laporan.id_post', '=', 'post.id_post')
            ->leftJoin('users as post_author', 'post.id_user', '=', 'post_author.id')
            ->select(
                'laporan.*',
                'users.name as nama_user',
                'users.email as email_user',
                'users.status_akun as status_akun_user',
                'users.banned_until as user_banned_until',
                'users.created_at as user_created_at',
                'post.caption as post_caption',
                'post.post_status as post_status',
                'post_author.name as nama_penulis_post',
                'post_author.email as email_penulis_post'
            )
            ->orderByDesc('laporan.id_laporan')
            ->get();

        $laporanAkun = [];
        $laporanPostingan = [];

        foreach ($rows as $row) {
            $statusDb   = strtolower($row->status_laporan ?? 'baru');
            $statusAkun = strtolower($row->status_akun_user ?? 'aktif');
            $tindakanDb = strtoupper($row->tindakan ?? '');

            if (empty($row->id_post) && $statusAkun === 'diblokir') {
                $statusUi = 'banned';
                $tindakan = 'BANNED';
            } elseif (in_array($statusDb, ['selesai', 'ditolak'])) {
                $statusUi = 'selesai';
                $tindakan = !empty($tindakanDb)
                    ? $tindakanDb
                    : ($statusDb === 'ditolak' ? 'DIABAIKAN' : 'WARNING');
            } else {
                $statusUi = 'baru';
                $tindakan = 'WARNING';
            }

            $namaUser = $row->nama_user ?? ('User #' . ($row->id_user ?? '0'));
            $username = '@' . Str::before($row->email_user ?? Str::slug($namaUser, '_'), '@');
            $inisial  = strtoupper(Str::substr($namaUser, 0, 1)) ?: 'U';

            $alasanLower = strtolower($row->alasan ?? '');
            $kategori = !empty($row->kategori)
                ? strtolower($row->kategori)
                : match (true) {
                    str_contains($alasanLower, 'sara'),
                    str_contains($alasanLower, 'kasar'),
                    str_contains($alasanLower, 'menyindir') => 'sara',
                    default => 'spam',
                };

            $risiko = !empty($row->tingkat_risiko)
                ? strtoupper($row->tingkat_risiko)
                : match ($statusDb) {
                    'pending'  => 'TINGGI',
                    'diproses' => 'SEDANG',
                    default    => 'RENDAH',
                };

            $waktu = !empty($row->created_at)
                ? Carbon::parse($row->created_at)->locale('id')->diffForHumans()
                : '-';

            $tglTutup = !empty($row->created_at)
                ? Carbon::parse($row->created_at)->locale('id')->isoFormat('D MMM YYYY, HH:mm')
                : '-';

            if (!empty($row->id_post)) {
                $namaPenulis = $row->nama_penulis_post ?? $namaUser;
                $emailPenulis = $row->email_penulis_post ?? $row->email_user;
                $usernamePenulis = '@' . Str::before($emailPenulis ?? Str::slug($namaPenulis, '_'), '@');
                $inisialPenulis  = strtoupper(Str::substr($namaPenulis, 0, 1)) ?: 'P';

                $cuplikanAsli = !empty($row->post_caption)
                    ? $row->post_caption
                    : 'Post ID #' . $row->id_post . ' (Postingan telah dihapus atau tidak memiliki caption)';

                $laporanPostingan[] = [
                    'id'              => $row->id_laporan,
                    'id_post'         => $row->id_post,
                    'penulis'         => $usernamePenulis,
                    'inisial'         => $inisialPenulis,
                    'waktu'           => $waktu,
                    'pelapor_count'   => 1,
                    'alasan'          => $row->alasan ?? '-',
                    'cuplikan'        => $cuplikanAsli,
                    'post_status'     => $row->post_status ?? '-',
                    'kategori'        => $kategori,
                    'status'          => $statusUi,
                    'tingkat_risiko'  => $risiko,
                    'tindakan'        => $tindakan,
                    'tanggal_ditutup' => $tglTutup,
                    'ditangani_oleh'  => !empty($row->id_admin) ? 'Admin #' . $row->id_admin : 'Admin',
                ];
            } else {
                $targetJenis = !empty($row->id_komentar)
                    ? 'Komentar #' . $row->id_komentar
                    : (!empty($row->id_review) ? 'Review #' . $row->id_review : 'Akun');

                $bannedUntilText = !empty($row->user_banned_until)
                    ? Carbon::parse($row->user_banned_until)->locale('id')->isoFormat('D MMMM YYYY, HH:mm') . ' WIB'
                    : 'Permanen';

                $laporanAkun[] = [
                    'id'              => $row->id_laporan,
                    'username'        => $username,
                    'inisial'         => $inisial,
                    'terdaftar'       => !empty($row->user_created_at)
                        ? Carbon::parse($row->user_created_at)->locale('id')->diffForHumans()
                        : 'Pengguna TaleMark',
                    'pelapor_count'   => 1,
                    'alasan'          => $row->alasan ?? '-',
                    'bukti'           => "Target laporan: {$targetJenis} (Akun Terlapor ID #{$row->id_user}).",
                    'kategori'        => $kategori,
                    'status'          => $statusUi,
                    'tingkat_risiko'  => $risiko,
                    'tindakan'        => $tindakan,
                    'banned_until'    => $bannedUntilText,
                    'tanggal_ditutup' => $tglTutup,
                    'ditangani_oleh'  => !empty($row->id_admin) ? 'Admin #' . $row->id_admin : 'Admin',
                ];
            }
        }

        $jumlahLaporanAkun      = collect($laporanAkun)->where('status', 'baru')->count();
        $jumlahLaporanPostingan = collect($laporanPostingan)->where('status', 'baru')->count();

        return view('admin.laporan-akun', compact(
            'laporanAkun',
            'laporanPostingan',
            'jumlahLaporanAkun',
            'jumlahLaporanPostingan'
        ));
    }

    public function ignore($id)
    {
        $this->updateStatusLaporan($id, 'ditolak');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Laporan berhasil diabaikan.');
    }

    public function warning(Request $request, $id)
    {
        $request->validate([
            'warn_message' => 'required|string|max:500',
        ]);

        // Tutup status laporan menjadi 'selesai' di database
        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Peringatan berhasil dicatat dan laporan ditutup.');
    }

    public function ban(Request $request, $id)
    {
        $laporan = DB::table('laporan')->where('id_laporan', $id)->first();

        // Tentukan tanggal selesai ban (null jika permanen)
        $isPermanen = $request->boolean('is_permanent') || $request->boolean('permanent') || $request->input('ban_type') === 'permanent';
        $bannedUntil = null;

        if (!$isPermanen) {
            if ($request->filled('banned_until')) {
                $bannedUntil = Carbon::parse($request->input('banned_until'));
            } elseif ($request->filled('end_date')) {
                $jamSelesai = $request->input('end_time') ?: '23:59';
                $bannedUntil = Carbon::parse($request->input('end_date') . ' ' . $jamSelesai);
            }
        }

        if ($laporan && !empty($laporan->id_user) && Schema::hasColumn('users', 'status_akun')) {
            $updateUser = [
                'status_akun' => 'diblokir',
                'updated_at'  => now(),
            ];

            if (Schema::hasColumn('users', 'banned_until')) {
                $updateUser['banned_until'] = $bannedUntil;
            }

            DB::table('users')
                ->where('id', $laporan->id_user)
                ->update($updateUser);
        }

        $this->updateStatusLaporan($id, 'selesai', 'BANNED');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Akun berhasil diblokir dan laporan diselesaikan.');
    }

    public function unban($id)
    {
        $laporan = DB::table('laporan')->where('id_laporan', $id)->first();

        if ($laporan && !empty($laporan->id_user) && Schema::hasColumn('users', 'status_akun')) {
            $updateUser = [
                'status_akun' => 'aktif',
                'updated_at'  => now(),
            ];

            if (Schema::hasColumn('users', 'banned_until')) {
                $updateUser['banned_until'] = null;
            }

            DB::table('users')
                ->where('id', $laporan->id_user)
                ->update($updateUser);
        }

        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Blokir akun berhasil dibuka.');
    }

    public function hidePost($id)
    {
        $laporan = DB::table('laporan')->where('id_laporan', $id)->first();

        if ($laporan && !empty($laporan->id_post)) {
            $statusTersembunyi = $this->resolveHiddenPostStatus();

            DB::table('post')
                ->where('id_post', $laporan->id_post)
                ->update([
                    'post_status' => $statusTersembunyi,
                    'update_at'   => now(),
                ]);
        }

        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Postingan berhasil disembunyikan dan laporan diselesaikan.');
    }

    public function deletePost($id)
    {
        DB::transaction(function () use ($id) {
            $laporan = DB::table('laporan')->where('id_laporan', $id)->first();

            if ($laporan) {
                $postId = $laporan->id_post;

                // 1. Hapus semua laporan terkait postingan ini agar tidak berpindah ke tab Laporan Akun
                if (!empty($postId)) {
                    DB::table('laporan')->where('id_post', $postId)->delete();
                } else {
                    DB::table('laporan')->where('id_laporan', $id)->delete();
                }

                // 2. Hapus postingan secara permanen dari tabel post
                if (!empty($postId)) {
                    DB::table('post')->where('id_post', $postId)->delete();
                }
            }
        });

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Postingan dan laporannya berhasil dihapus secara permanen.');
    }

    private function resolveHiddenPostStatus(): string
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `post` LIKE 'post_status'");
        if ($column && isset($column->Type)) {
            foreach (['disembunyikan', 'hidden', 'privat', 'nonaktif', 'arsip', 'draft'] as $candidate) {
                if (str_contains(strtolower($column->Type), "'{$candidate}'")) {
                    return $candidate;
                }
            }
        }

        return 'privat';
    }

    private function updateStatusLaporan($id, string $status, ?string $tindakan = null): void
    {
        $update = ['status_laporan' => $status];

        if ($tindakan !== null && Schema::hasColumn('laporan', 'tindakan')) {
            $update['tindakan'] = $tindakan;
        }

        $adminId = session('admin_id') ?? session('id_admin');
        if ($adminId && Schema::hasTable('admin') && DB::table('admin')->where('id_admin', $adminId)->exists()) {
            $update['id_admin'] = $adminId;
        }

        DB::table('laporan')->where('id_laporan', $id)->update($update);
    }
}
