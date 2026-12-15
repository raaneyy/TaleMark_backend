<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    // CREATE -> mencatat DATA_INSERT ke audit_logs
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_user'     => ['required', 'integer'],
            'id_buku'     => ['required', 'integer'],
            'status_baca' => ['required', 'string'],
        ]);

        $libraryId = ((int) DB::table('library')->max('id_library')) + 1;

        DB::table('library')->insert([
            'id_library'  => $libraryId,
            'id_user'     => $validated['id_user'],
            'id_buku'     => $validated['id_buku'],
            'status_baca' => $validated['status_baca'],
        ]);

        $actorId = (string) ($request->input('actor_id') ?? $validated['id_user']);
        $actorType = (string) ($request->input('actor_type') ?? 'user');

        DB::table('audit_logs')->insert([
            'actor_id'    => $actorId,
            'actor_type'  => $actorType,
            'event_type'  => 'DATA_INSERT',
            'action'      => 'CREATE_LIBRARY',
            'object_type' => 'library',
            'object_id'   => (string) $libraryId,
            'route'       => $request->path(),
            'method'      => $request->method(),
            'result'      => 'SUCCESS',
            'status_code' => 201,
            'request_id'  => $request->header('X-Request-ID'),
            'ip_address'  => $request->ip(),
            'details'     => json_encode([
                'id_buku'     => (string) $validated['id_buku'],
                'status_baca' => $validated['status_baca'],
            ]),
            'created_at'  => now(),
        ]);

        return response()->json([
            'message'    => 'Data library berhasil ditambahkan',
            'id_library' => $libraryId,
        ], 201);
    }

    // UPDATE -> mencatat DATA_UPDATE ke audit_logs
    public function update(Request $request, int $id)
    {
        $validated = $request->validate([
            'status_baca' => ['required', 'string'],
        ]);

        DB::table('library')
            ->where('id_library', $id)
            ->update([
                'status_baca' => $validated['status_baca'],
            ]);

        $actorId = (string) ($request->input('actor_id') ?? 'admin');

        DB::table('audit_logs')->insert([
            'actor_id'    => $actorId,
            'actor_type'  => 'admin',
            'event_type'  => 'DATA_UPDATE',
            'action'      => 'UPDATE_LIBRARY',
            'object_type' => 'library',
            'object_id'   => (string) $id,
            'route'       => $request->path(),
            'method'      => $request->method(),
            'result'      => 'SUCCESS',
            'status_code' => 200,
            'request_id'  => $request->header('X-Request-ID'),
            'ip_address'  => $request->ip(),
            'details'     => json_encode([
                'changed_fields' => ['status_baca'],
                'status_baca'    => $validated['status_baca'],
            ]),
            'created_at'  => now(),
        ]);

        return response()->json([
            'message'    => 'Data library berhasil diperbarui',
            'id_library' => $id,
        ]);
    }

    // DELETE -> mencatat DATA_DELETE ke audit_logs
    public function destroy(Request $request, int $id)
    {
        DB::table('library')
            ->where('id_library', $id)
            ->delete();

        $actorId = (string) ($request->input('actor_id') ?? 'admin');

        DB::table('audit_logs')->insert([
            'actor_id'    => $actorId,
            'actor_type'  => 'admin',
            'event_type'  => 'DATA_DELETE',
            'action'      => 'DELETE_LIBRARY',
            'object_type' => 'library',
            'object_id'   => (string) $id,
            'route'       => $request->path(),
            'method'      => $request->method(),
            'result'      => 'SUCCESS',
            'status_code' => 200,
            'request_id'  => $request->header('X-Request-ID'),
            'ip_address'  => $request->ip(),
            'details'     => json_encode([
                'deleted_object' => 'library',
            ]),
            'created_at'  => now(),
        ]);

        return response()->json([
            'message'    => 'Data library berhasil dihapus',
            'id_library' => $id,
        ]);
    }
}