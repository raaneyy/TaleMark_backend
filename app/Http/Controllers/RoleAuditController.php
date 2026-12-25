<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleAuditController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'actor_id'       => ['required', 'string'],
            'target_user_id' => ['required', 'string'],
            'old_role'       => ['required', 'string'],
            'new_role'       => ['required', 'string'],
        ]);

        DB::table('audit_logs')->insert([
            'actor_id'    => $validated['actor_id'],
            'actor_type'  => 'admin',
            'event_type'  => 'ROLE_CHANGED',
            'action'      => 'ASSIGN_ROLE',
            'object_type' => 'user',
            'object_id'   => $validated['target_user_id'],
            'route'       => $request->path(),
            'method'      => $request->method(),
            'result'      => 'SUCCESS',
            'status_code' => 200,
            'request_id'  => $request->header('X-Request-ID'),
            'ip_address'  => $request->ip(),
            'details'     => json_encode([
                'old_role' => $validated['old_role'],
                'new_role' => $validated['new_role'],
            ]),
            'created_at'  => now(),
        ]);

        return response()->json([
            'message'   => 'Event ROLE_CHANGED berhasil dicatat',
            'object_id' => $validated['target_user_id'],
        ], 200);
    }
}