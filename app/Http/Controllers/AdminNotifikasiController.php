<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminNotifikasiController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $totalPembaca = DB::table('users')->count();

        $rows = DB::table('notifikasi')
            ->orderByDesc('waktu_kirim')
            ->orderByDesc('id_notifikasi')
            ->get();

        $riwayatSiaran = $rows->map(function ($row) use ($now, $totalPembaca) {
            $waktuKirim = Carbon::parse($row->waktu_kirim);
            $isTerjadwal = $waktuKirim->gt($now);

            return [
                'id'           => $row->id_notifikasi,
                'status'       => $isTerjadwal ? 'terjadwal' : 'terkirim',
                'label_status' => $isTerjadwal ? 'TERJADWAL' : 'TERKIRIM',
                'waktu'        => $waktuKirim->locale('id')->isoFormat('D MMM YYYY HH:mm'),
                'jadwal_kirim' => 'Dikirim pada ' . $waktuKirim->locale('id')->isoFormat('D MMM YYYY, HH:mm'),
                'tanggal_raw'  => $waktuKirim->format('Y-m-d'),
                'jam_raw'      => $waktuKirim->format('H:i'),
                'judul'        => $row->judul,
                'isi'          => $row->isi,
                'terjangkau'   => number_format($totalPembaca, 0, ',', '.'),
                'dibaca'       => '100%',
            ];
        })->values()->all();

        return view('admin.siaran-notifikasi', compact('riwayatSiaran'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul'     => 'required|string|max:150',
            'isi_pesan' => 'required|string',
            'jadwal'    => 'required|in:sekarang,jadwalkan',
            'tanggal'   => 'required_if:jadwal,jadwalkan|nullable|date',
            'jam'       => 'required_if:jadwal,jadwalkan|nullable',
        ], [
            'judul.required'       => 'Judul notifikasi wajib diisi.',
            'isi_pesan.required'   => 'Isi pesan editorial wajib diisi.',
            'tanggal.required_if'  => 'Tanggal pengiriman wajib diisi untuk notifikasi terjadwal.',
            'jam.required_if'      => 'Waktu pengiriman wajib diisi untuk notifikasi terjadwal.',
        ]);

        if ($request->jadwal === 'jadwalkan') {
            $waktuKirim = Carbon::parse($request->tanggal . ' ' . $request->jam);
            if ($waktuKirim->lte(Carbon::now())) {
                return back()
                    ->withInput()
                    ->with('error', 'Waktu pengiriman terjadwal harus setelah waktu sekarang.');
            }
        } else {
            $waktuKirim = Carbon::now();
        }

        $adminId = session('admin_id')
            ?? session('id_admin')
            ?? DB::table('admin')->value('id_admin')
            ?? 1;

        DB::table('notifikasi')->insert([
            'id_admin'    => $adminId,
            'judul'       => $request->judul,
            'isi'         => $request->isi_pesan,
            'waktu_kirim' => $waktuKirim->format('Y-m-d H:i:s'),
        ]);

        $pesanSukses = $request->jadwal === 'jadwalkan'
            ? 'Notifikasi berhasil dijadwalkan untuk ' . $waktuKirim->locale('id')->isoFormat('D MMM YYYY, HH:mm') . '.'
            : 'Notifikasi “' . $request->judul . '” berhasil dikirim.';

        return redirect()
            ->route('admin.siaran-notifikasi')
            ->with('success', $pesanSukses);
    }

    public function update(Request $request, $id)
    {
        $notif = DB::table('notifikasi')->where('id_notifikasi', $id)->first();
        if (!$notif) {
            return redirect()
                ->route('admin.siaran-notifikasi')
                ->with('error', 'Data notifikasi tidak ditemukan.');
        }

        $request->validate([
            'judul'     => 'required|string|max:150',
            'isi_pesan' => 'required|string',
            'jadwal'    => 'required|in:sekarang,jadwalkan',
            'tanggal'   => 'required_if:jadwal,jadwalkan|nullable|date',
            'jam'       => 'required_if:jadwal,jadwalkan|nullable',
        ]);

        if ($request->jadwal === 'jadwalkan') {
            $waktuKirim = Carbon::parse($request->tanggal . ' ' . $request->jam);
            if ($waktuKirim->lte(Carbon::now())) {
                return back()
                    ->withInput()
                    ->with('error', 'Waktu pengiriman terjadwal harus setelah waktu sekarang.');
            }
        } else {
            $waktuKirim = Carbon::now();
        }

        DB::table('notifikasi')
            ->where('id_notifikasi', $id)
            ->update([
                'judul'       => $request->judul,
                'isi'         => $request->isi_pesan,
                'waktu_kirim' => $waktuKirim->format('Y-m-d H:i:s'),
            ]);

        return redirect()
            ->route('admin.siaran-notifikasi')
            ->with('success', 'Perubahan pada notifikasi “' . $request->judul . '” berhasil disimpan.');
    }

    public function destroy($id)
    {
        $deleted = DB::table('notifikasi')->where('id_notifikasi', $id)->delete();

        if (!$deleted) {
            return redirect()
                ->route('admin.siaran-notifikasi')
                ->with('error', 'Notifikasi tidak ditemukan atau sudah dihapus.');
        }

        return redirect()
            ->route('admin.siaran-notifikasi')
            ->with('success', 'Jadwal notifikasi berhasil dibatalkan dan dihapus.');
    }
}
