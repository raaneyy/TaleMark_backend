<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UnauthorizedAuditController extends Controller
{
    public function restrictedAction(Request $request, string $targetId)
    {
        $actorId   = (string) ($request->input('actor_id') ?? '1');
        $actorType = (string) ($request->input('actor_type') ?? 'user');

        // Jika bukan admin, tolak (403) tanpa mengubah data dan catat UNAUTHORIZED_ACTION
        if ($actorType !== 'admin') {
            DB::table('audit_logs')->insert([
                'actor_id'    => $actorId,
                'actor_type'  => $actorType,
                'event_type'  => 'UNAUTHORIZED_ACTION',
                'action'      => 'DELETE_USER',
                'object_type' => 'user',
                'object_id'   => (string) $targetId,
                'route'       => $request->path(),
                'method'      => $request->method(),
                'result'      => 'DENIED',
                'status_code' => 403,
                'request_id'  => $request->header('X-Request-ID'),
                'ip_address'  => $request->ip(),
                'details'     => json_encode([
                    'reason'        => 'insufficient_role',
                    'required_role' => 'admin',
                    'current_role'  => $actorType,
                ]),
                'created_at'  => now(),
            ]);

            return response()->json([
                'message'     => 'Akses ditolak: hanya admin yang berhak melakukan aksi ini.',
                'status_code' => 403,
                'result'      => 'DENIED',
            ], 403);
        }

        return response()->json([
            'message'   => 'Akses diizinkan untuk admin.',
            'target_id' => $targetId,
        ], 200);
    }
}