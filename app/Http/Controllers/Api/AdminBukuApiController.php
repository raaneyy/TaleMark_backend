<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminBukuApiController extends Controller
{
    public function index(Request $request)
    {
        $this->pastikanAdmin($request);

        return response()->json(['data' => Buku::orderBy('id_buku')->get()]);
    }

    public function show(Request $request, int $id)
    {
        $this->pastikanAdmin($request);

        return response()->json(['data' => Buku::findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $admin = $this->pastikanAdmin($request);
        $validator = Validator::make($request->all(), $this->aturan());

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $buku = Buku::create($validator->validated() + [
            'id_admin' => $admin->id_admin,
            'status_validasi' => 'valid',
        ]);

        return response()->json(['data' => $buku], 201);
    }

    public function update(Request $request, int $id)
    {
        $this->pastikanAdmin($request);
        $buku = Buku::findOrFail($id);
        $validator = Validator::make($request->all(), $this->aturan($id));

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $buku->update($validator->validated());

        return response()->json(['data' => $buku]);
    }

    public function destroy(Request $request, int $id)
    {
        $this->pastikanAdmin($request);
        Buku::findOrFail($id)->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    private function pastikanAdmin(Request $request): Admin
    {
        abort_unless($request->user() instanceof Admin, 401);

        return $request->user();
    }

    private function aturan(?int $id = null): array
    {
        return [
            'book_name' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:150'],
            'isbn' => ['required', 'string', 'max:20', Rule::unique('buku', 'isbn')->ignore($id, 'id_buku')],
            'genre' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
