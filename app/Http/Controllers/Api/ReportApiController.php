<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BlockHelper;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportApiController extends Controller
{
    private const ALLOWED_REASONS = [
        'Spam atau promosi berlebihan',
        'Pelecehan atau perundungan',
        'Ujaran kebencian',
        'Informasi palsu atau menyesatkan',
        'Pelanggaran hak cipta',
        'Spoiler tanpa peringatan',
        'Lainnya',
    ];

    private function blockedResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'Akun pengguna tidak aktif atau diblokir.',
        ], 403);
    }

    //mengirim laporan untuk sebuah postingan
    public function storePostReport(Request $request, $idPost)
    {
        $user = $request->user();
        if (($user->status_akun ?? 'aktif') !== 'aktif') {
            return $this->blockedResponse();
        }

        //validasi pilihan alasan & keterangan
        $validated = $request->validate([
            'reason' => ['required', 'string', 'in:' . implode(',', self::ALLOWED_REASONS)],
            'detail' => ['nullable', 'string', 'max:200'],
        ], [
            'reason.required' => 'Alasan pelaporan wajib dipilih.',
            'reason.in' => 'Alasan pelaporan tidak valid.',
            'detail.max' => 'Keterangan maksimal 200 karakter.',
        ]);

        $reason = $validated['reason'];
        $detail = trim((string) ($validated['detail'] ?? ''));

        //validasi ulang di sisi server. Untuk alasan "Lainnya" wajib minimal 10 karakter
        if ($reason === 'Lainnya') {
            if (mb_strlen($detail) < 10) {
                return response()->json([
                    'success' => false,
                    'message' => 'Berikan alasan minimal 10 karakter.',
                ], 422);
            }
            $alasanFinal = 'Lainnya: ' . $detail;
        } else {
            $alasanFinal = $reason;
        }

        //ambil data postingan lengkap (beserta kutipan & buku jika ada) untuk cuplikan bukti
        $post = DB::table('post')
            ->leftJoin('kutipan', 'post.id_kutipan', '=', 'kutipan.id_kutipan')
            ->leftJoin('buku', 'kutipan.id_buku', '=', 'buku.id_buku')
            ->where('post.id_post', $idPost)
            ->select(
                'post.id_post',
                'post.id_user',
                'post.post_status',
                'post.disembunyikan_admin',
                'post.caption',
                'kutipan.isi_kutipan',
                'buku.book_name',
                'buku.author as book_author'
            )
            ->first();

        if (!$post || !empty($post->disembunyikan_admin) || BlockHelper::isBlockedBetween((int) $user->id, (int) $post->id_user)) {
         return BlockHelper::notAvailableResponse();
        }

        //authorization, langkah keamanan, tidak boleh melaporkan postingan milik sendiri
        if ((int) $post->id_user === (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak dapat melaporkan postingan milik sendiri.',
            ], 403);
        }

        //authorization, langkah keamanan (kalau kejadian) postingan privat tidak boleh dilaporkan orang lain
        if ($post->post_status === 'privat') {
            return response()->json([
                'success' => false,
                'message' => 'Postingan privat tidak dapat dilaporkan.',
            ], 403);
        }

        //ngecek apakah pelapor sudah pernah melaporkan postingan ini
        $alreadyReported = DB::table('laporan')
            ->where('id_user', $user->id)
            ->where('id_post', $idPost)
            ->exists();

        if ($alreadyReported) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah melaporkan postingan ini.',
            ], 409);
        }

        //nyusun cuplikan isi postingan saat dilaporkan agar bukti utuh meski postingan diedit/dihapus
        $bagianCuplikan = [];
        if (!empty($post->book_name)) {
            $infoBuku = 'Buku: ' . $post->book_name;
            if (!empty($post->book_author)) {
                $infoBuku .= ' (' . $post->book_author . ')';
            }
            $bagianCuplikan[] = $infoBuku;
        }
        if (!empty($post->isi_kutipan)) {
            $bagianCuplikan[] = 'Kutipan: "' . trim($post->isi_kutipan) . '"';
        }
        if (!empty($post->caption)) {
            $bagianCuplikan[] = 'Caption: ' . trim($post->caption);
        }
        $cuplikanPost = implode("\n", $bagianCuplikan);

        try {
            $idLaporan = DB::table('laporan')->insertGetId([
                'id_user' => $user->id,
                'id_post' => (int) $idPost,
                'id_komentar' => null,
                'id_review' => null,
                'id_admin' => null,
                'alasan' => $alasanFinal,
                'cuplikan_post' => $cuplikanPost !== '' ? $cuplikanPost : null,
                'id_pemilik_post' => (int) $post->id_user,
                'status_laporan' => 'baru',
                'created_at' => now(),
            ]);
        } catch (QueryException $e) {
            //langkah keamanan, tangkap tabrakan 2 ketukan cepat (race condition) dari kunci UNIQUE database
            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = $e->errorInfo[1] ?? null;
            if ($sqlState === '23000' && (int) $driverCode === 1062) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kamu sudah melaporkan postingan ini.',
                ], 409);
            }
            throw $e;
        }

        return response()->json([
            'success' => true,
            'message' => 'Postingan berhasil dilaporkan. Terima kasih telah menjaga komunitas TaleMark.',
            'data' => [
                'id_laporan' => (int) $idLaporan,
                'id_post' => (int) $idPost,
                'status_laporan' => 'baru',
            ],
        ], 201);
    }
}
