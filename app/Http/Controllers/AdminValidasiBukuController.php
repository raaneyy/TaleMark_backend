<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminValidasiBukuController extends Controller
{
    public function index(Request $request)
    {
        $kolomCover    = collect(['cover', 'sampul', 'image', 'gambar'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        $kolomPenerbit = collect(['penerbit', 'publisher'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        $kolomFormat   = collect(['format'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        $punyaCreated  = Schema::hasColumn('buku', 'created_at');
        $locale        = app()->getLocale() === 'en' ? 'en' : 'id';

        $rows = DB::table('buku')
            ->leftJoin('users', 'buku.id_user', '=', 'users.id')
            ->select('buku.*', 'users.name as nama_user', 'users.email as email_user')
            ->orderByDesc('buku.id_buku')
            ->get();

        $bukuPengajuan = $rows->map(function ($b) use ($kolomCover, $kolomPenerbit, $kolomFormat, $punyaCreated, $locale) {
            $statusDb = strtolower($b->status_validasi ?? 'pending');
            $statusUi = match ($statusDb) {
                'disetujui' => 'disetujui',
                'ditolak'   => 'ditolak',
                default     => 'menunggu',
            };

            $badge = match ($statusDb) {
                'disetujui' => !empty($b->id_user) ? 'DISETUJUI' : 'DITAMBAHKAN ADMIN',
                'ditolak'   => 'DITOLAK',
                default     => 'MENUNGGU VERIFIKASI',
            };

            if (!empty($b->nama_user)) {
                $username = Str::before($b->email_user ?? 'user', '@');
                $pengaju  = "{$b->nama_user} (@{$username})";
            } else {
                $pengaju = __('Admin (manual)');
            }

            $tanggal = ($punyaCreated && !empty($b->created_at))
                ? Carbon::parse($b->created_at)->locale($locale)->isoFormat('D MMM YYYY')
                : (!empty($b->release_date) ? Carbon::parse($b->release_date)->format('Y') : '-');

            $formatLabel = ($kolomFormat && !empty($b->{$kolomFormat}))
                ? $b->{$kolomFormat}
                : (!empty($b->page) ? $b->page . ' ' . __('H') : 'Paperback');

            return [
                'id'           => $b->id_buku,
                'judul'        => $b->book_name ?? __('Tanpa Judul'),
                'penulis'      => $b->author ?? '-',
                'kategori'     => __($b->genre ?? 'Umum'),
                'penerbit'     => ($kolomPenerbit && !empty($b->{$kolomPenerbit})) ? $b->{$kolomPenerbit} : __('Katalog TaleMark'),
                'format'       => $formatLabel,
                'halaman'      => $b->page ?? '',
                'tahun_terbit' => !empty($b->release_date) ? Carbon::parse($b->release_date)->format('Y') : '',
                'sinopsis'     => $b->synopsis ?? '',
                'sampul'       => ($kolomCover && !empty($b->{$kolomCover})) ? $b->{$kolomCover} : '',
                'isbn'         => $b->isbn ?? '-',
                'pengaju'      => $pengaju,
                'tanggal'      => $tanggal,
                'status'       => $statusUi,
                'badge'        => $badge,
                'is_approved'  => $statusDb === 'disetujui',
            ];
        })->values()->all();

        $jumlahSemua     = count($bukuPengajuan);
        $jumlahMenunggu  = collect($bukuPengajuan)->where('status', 'menunggu')->count();
        $jumlahDisetujui = collect($bukuPengajuan)->where('status', 'disetujui')->count();

        // Jika halaman dibuka dengan ?edit=ID, siapkan data buku yang sedang diedit
        $bukuEdit = null;
        if ($request->filled('edit')) {
            $bukuEdit = collect($bukuPengajuan)->firstWhere('id', (int) $request->query('edit'));
        }

        return view('admin.validasi-buku', compact(
            'bukuPengajuan',
            'jumlahSemua',
            'jumlahMenunggu',
            'jumlahDisetujui',
            'bukuEdit'
        ));
    }

    public function edit($id)
    {
        return redirect()->route('admin.validasi-buku', ['edit' => $id]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul'        => 'required|string|max:255',
            'penulis'      => 'required|string|max:150',
            'penerbit'     => 'required|string|max:120',
            'isbn'         => 'required|string|max:20|unique:buku,isbn',
            'kategori'     => 'required|string|max:100',
            'format'       => 'required|string|max:50',
            'country'      => 'nullable|string|max:100',
            'halaman'      => 'nullable|integer|min:1|max:10000',
            'tahun_terbit' => 'nullable|digits:4',
            'sinopsis'     => 'nullable|string|max:1000',
            'sampul'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'isbn.unique' => __('ISBN ini sudah terdaftar di katalog buku.'),
        ]);

        $pathSampul = null;
        if ($request->hasFile('sampul')) {
            if (!is_dir(public_path('images/books'))) {
                mkdir(public_path('images/books'), 0755, true);
            }
            $file = $request->file('sampul');
            $namaFile = time() . '_' . Str::slug($request->judul) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/books'), $namaFile);
            $pathSampul = 'images/books/' . $namaFile;
        }

        $dataInsert = [
            'book_name'       => $request->judul,
            'author'          => $request->penulis,
            'isbn'            => $request->isbn,
            'genre'           => $request->kategori,
            'page'            => $request->halaman ?: null,
            'release_date'    => $request->tahun_terbit ? $request->tahun_terbit . '-01-01' : null,
            'synopsis'        => $request->sinopsis ?: null,
            'status_validasi' => 'disetujui',
        ];

        $adminId = session('admin_id') ?? session('id_admin');
        if ($adminId && Schema::hasColumn('buku', 'id_admin')) {
            $dataInsert['id_admin'] = $adminId;
        }

        $kolomCover = collect(['cover', 'sampul', 'image', 'gambar'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        if ($kolomCover && $pathSampul) {
            $dataInsert[$kolomCover] = $pathSampul;
        }

        $kolomPenerbit = collect(['penerbit', 'publisher'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        if ($kolomPenerbit) {
            $dataInsert[$kolomPenerbit] = $request->penerbit;
        }

        if (Schema::hasColumn('buku', 'format')) {
            $dataInsert['format'] = $request->input('format');
        }

        if (Schema::hasColumn('buku', 'country')) {
            $dataInsert['country'] = $request->filled('country') ? trim($request->input('country')) : null;
        }

        if (Schema::hasColumn('buku', 'created_at')) {
            $dataInsert['created_at'] = now();
        }
        if (Schema::hasColumn('buku', 'updated_at')) {
            $dataInsert['updated_at'] = now();
        }

        DB::table('buku')->insert($dataInsert);

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __('“:judul” berhasil ditambahkan ke katalog.', ['judul' => $request->judul]));
    }

    public function update(Request $request, $id)
    {
        $bukuLama = DB::table('buku')->where('id_buku', $id)->first();
        if (!$bukuLama) {
            return redirect()
                ->route('admin.validasi-buku')
                ->with('error', __('Data buku tidak ditemukan.'));
        }

        $request->validate([
            'judul'        => 'required|string|max:255',
            'penulis'      => 'required|string|max:150',
            'penerbit'     => 'required|string|max:120',
            'isbn'         => 'required|string|max:20|unique:buku,isbn,' . $id . ',id_buku',
            'kategori'     => 'required|string|max:100',
            'format'       => 'required|string|max:50',
            'halaman'      => 'nullable|integer|min:1|max:10000',
            'tahun_terbit' => 'nullable|digits:4',
            'sinopsis'     => 'nullable|string|max:1000',
            'sampul'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'isbn.unique' => __('ISBN ini sudah digunakan oleh buku lain di katalog.'),
        ]);

        $dataUpdate = [
            'book_name'    => $request->judul,
            'author'       => $request->penulis,
            'isbn'         => $request->isbn,
            'genre'        => $request->kategori,
            'page'         => $request->halaman ?: null,
            'release_date' => $request->tahun_terbit ? $request->tahun_terbit . '-01-01' : null,
            'synopsis'     => $request->sinopsis ?: null,
        ];

        $kolomCover = collect(['cover', 'sampul', 'image', 'gambar'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        if ($kolomCover && $request->hasFile('sampul')) {
            if (!is_dir(public_path('images/books'))) {
                mkdir(public_path('images/books'), 0755, true);
            }

            // Hapus file cover lama jika ada
            $coverLama = $bukuLama->{$kolomCover} ?? null;
            if ($coverLama && file_exists(public_path($coverLama))) {
                @unlink(public_path($coverLama));
            }

            $file = $request->file('sampul');
            $namaFile = time() . '_' . Str::slug($request->judul) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/books'), $namaFile);
            $dataUpdate[$kolomCover] = 'images/books/' . $namaFile;
        }

        $kolomPenerbit = collect(['penerbit', 'publisher'])->first(fn ($c) => Schema::hasColumn('buku', $c));
        if ($kolomPenerbit) {
            $dataUpdate[$kolomPenerbit] = $request->penerbit;
        }

        if (Schema::hasColumn('buku', 'format')) {
            $dataUpdate['format'] = $request->input('format');
        }

        if (Schema::hasColumn('buku', 'updated_at')) {
            $dataUpdate['updated_at'] = now();
        }

        DB::table('buku')->where('id_buku', $id)->update($dataUpdate);

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __('Perubahan pada buku “:judul” berhasil disimpan.', ['judul' => $request->judul]));
    }

    public function destroy($id)
    {
        $buku = DB::table('buku')->where('id_buku', $id)->first();
        if ($buku) {
            $kolomCover = collect(['cover', 'sampul', 'image', 'gambar'])->first(fn ($c) => Schema::hasColumn('buku', $c));
            if ($kolomCover && !empty($buku->{$kolomCover}) && file_exists(public_path($buku->{$kolomCover}))) {
                @unlink(public_path($buku->{$kolomCover}));
            }

            DB::table('buku')->where('id_buku', $id)->delete();
        }

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __('Buku berhasil dihapus dari katalog.'));
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids  = $request->input('ids', []);
        $list = DB::table('buku')->whereIn('id_buku', $ids)->get();

        if ($list->isNotEmpty()) {
            $kolomCover = collect(['cover', 'sampul', 'image', 'gambar'])
                ->first(fn ($c) => Schema::hasColumn('buku', $c));

            if ($kolomCover) {
                foreach ($list as $buku) {
                    if (!empty($buku->{$kolomCover}) && file_exists(public_path($buku->{$kolomCover}))) {
                        @unlink(public_path($buku->{$kolomCover}));
                    }
                }
            }

            DB::table('buku')->whereIn('id_buku', $ids)->delete();
        }

        $jumlah = $list->count();

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __(':jumlah buku berhasil dihapus dari katalog.', ['jumlah' => $jumlah]));
    }

    public function approve($id)
    {
        $update = [
            'status_validasi' => 'disetujui',
        ];

        $adminId = session('admin_id') ?? session('id_admin');
        if ($adminId && Schema::hasTable('admin') && DB::table('admin')->where('id_admin', $adminId)->exists()) {
            $update['id_admin'] = $adminId;
        }

        if (Schema::hasColumn('buku', 'updated_at')) {
            $update['updated_at'] = now();
        }

        DB::table('buku')->where('id_buku', $id)->update($update);

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __('Pengajuan buku berhasil disetujui dan ditambahkan ke katalog.'));
    }

    public function reject(Request $request, $id)
    {
        $request->validate([
            'alasan'  => 'required|string|max:255',
            'catatan' => 'nullable|string|max:500',
        ]);

        $update = [
            'status_validasi' => 'ditolak',
        ];

        $adminId = session('admin_id') ?? session('id_admin');
        if ($adminId && Schema::hasTable('admin') && DB::table('admin')->where('id_admin', $adminId)->exists()) {
            $update['id_admin'] = $adminId;
        }

        if (Schema::hasColumn('buku', 'updated_at')) {
            $update['updated_at'] = now();
        }

        DB::table('buku')->where('id_buku', $id)->update($update);

        return redirect()
            ->route('admin.validasi-buku')
            ->with('success', __('Pengajuan buku berhasil ditolak.'));
    }
}
