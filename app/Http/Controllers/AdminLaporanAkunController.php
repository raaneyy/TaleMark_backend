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
        $rows = DB::table('laporan')
            ->leftJoin('users', 'laporan.id_user', '=', 'users.id')
            ->select(
                'laporan.*',
                'users.name as nama_user',
                'users.email as email_user',
                'users.created_at as user_created_at'
            )
            ->orderByDesc('laporan.id_laporan')
            ->get();

        $laporanAkun = [];
        $laporanPostingan = [];

        foreach ($rows as $row) {
            $statusDb = strtolower($row->status_laporan ?? 'pending');
            $statusUi = in_array($statusDb, ['selesai', 'ditolak']) ? 'selesai' : 'baru';

            $namaUser = $row->nama_user ?? ('User #' . ($row->id_user ?? '0'));
            $username = '@' . Str::before($row->email_user ?? Str::slug($namaUser, '_'), '@');
            $inisial  = strtoupper(Str::substr($namaUser, 0, 1)) ?: 'U';

            $alasanLower = strtolower($row->alasan ?? '');
            $kategori = match (true) {
                str_contains($alasanLower, 'sara'),
                str_contains($alasanLower, 'kasar'),
                str_contains($alasanLower, 'menyindir') => 'sara',
                default => 'spam',
            };

            $risiko = match ($statusDb) {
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

            $tindakan = $statusDb === 'ditolak' ? 'DIABAIKAN' : 'WARNING';

            if (!empty($row->id_post)) {
                $laporanPostingan[] = [
                    'id'             => $row->id_laporan,
                    'penulis'        => $username,
                    'inisial'        => $inisial,
                    'waktu'          => $waktu,
                    'pelapor_count'  => 1,
                    'alasan'         => $row->alasan ?? '-',
                    'cuplikan'       => 'Post ID #' . $row->id_post . ' — ' . ($row->alasan ?? ''),
                    'kategori'       => $kategori,
                    'status'         => $statusUi,
                    'tingkat_risiko' => $risiko,
                ];
            } else {
                $targetJenis = !empty($row->id_komentar)
                    ? 'Komentar #' . $row->id_komentar
                    : (!empty($row->id_review) ? 'Review #' . $row->id_review : 'Akun');

                $laporanAkun[] = [
                    'id'              => $row->id_laporan,
                    'username'        => $username,
                    'inisial'         => $inisial,
                    'terdaftar'       => !empty($row->user_created_at)
                        ? Carbon::parse($row->user_created_at)->locale('id')->diffForHumans()
                        : 'Pengguna TaleMark',
                    'pelapor_count'   => 1,
                    'alasan'          => $row->alasan ?? '-',
                    'bukti'           => "Target laporan: {$targetJenis} (Pelapor ID #{$row->id_user}).",
                    'kategori'        => $kategori,
                    'status'          => $statusUi,
                    'tingkat_risiko'  => $risiko,
                    'tindakan'        => $tindakan,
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

        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Peringatan berhasil dikirim dan laporan ditutup.');
    }

    public function ban(Request $request, $id)
    {
        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Akun berhasil ditangguhkan dan laporan diselesaikan.');
    }

    public function unban($id)
    {
        $this->updateStatusLaporan($id, 'selesai');

        return redirect()
            ->route('admin.laporan-akun')
            ->with('success', 'Blokir akun berhasil dibuka.');
    }

    private function updateStatusLaporan($id, string $status): void
    {
        $update = ['status_laporan' => $status];

        $adminId = session('admin_id') ?? session('id_admin');
        if ($adminId && Schema::hasTable('admin') && DB::table('admin')->where('id_admin', $adminId)->exists()) {
            $update['id_admin'] = $adminId;
        }

        DB::table('laporan')->where('id_laporan', $id)->update($update);
    }
}
