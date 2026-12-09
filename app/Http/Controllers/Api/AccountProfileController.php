<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedPostResource;
use App\Http\Resources\UserProfileResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountProfileController extends Controller
{
    /**
     * Tampilkan profil lengkap dan statistik akun pengguna yang sedang login.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->loadCount([
            'followers',
            'following',
            'feedPosts',
        ]);

        $user->unread_notifications_count = $user->userNotifications()
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'data' => new UserProfileResource($user),
        ]);
    }

    /**
     * Perbarui informasi profil akun (nama, username, bio, email, atau avatar).
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[A-Za-z0-9_.]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan garis bawah.',
            'username.unique' => 'Username ini sudah digunakan.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'avatar.image' => 'Avatar harus berupa file gambar.',
            'avatar.max' => 'Ukuran avatar maksimal 2 MB.',
        ]);

        if (isset($validated['username'])) {
            $validated['username'] = Str::lower($validated['username']);
        }

        if ($request->hasFile('avatar')) {
            $this->deleteLocalAvatar($user->avatar);
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        } else {
            unset($validated['avatar']);
        }

        $user->update($validated);
        $user->loadCount(['followers', 'following', 'feedPosts']);
        $user->unread_notifications_count = $user->userNotifications()
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Profil akun berhasil diperbarui.',
            'data' => new UserProfileResource($user),
        ]);
    }

    /**
     * Unggah atau ganti foto avatar profil.
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'File avatar wajib dipilih.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $user = $request->user();
        $this->deleteLocalAvatar($user->avatar);

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update(['avatar' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'data' => [
                'avatar_url' => $user->avatar_url,
            ],
        ]);
    }

    /**
     * Hapus foto avatar profil agar kembali ke inisial huruf.
     */
    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->deleteLocalAvatar($user->avatar);
        $user->update(['avatar' => null]);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil dihapus.',
            'data' => new UserProfileResource($user),
        ]);
    }

    /**
     * Ubah kata sandi akun dari menu pengaturan.
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * Tampilkan daftar postingan yang di-bookmark oleh pengguna.
     */
    public function bookmarks(Request $request): JsonResponse
    {
        $user = $request->user();
        $limit = min(50, max(1, (int) $request->input('limit', 15)));

        $posts = $user->bookmarkedPosts()
            ->withFeedDetails($user)
            ->latest('post_bookmarks.created_at')
            ->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => FeedPostResource::collection($posts->items()),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    private function deleteLocalAvatar(?string $avatar): void
    {
        if ($avatar && ! Str::startsWith($avatar, ['http://', 'https://'])) {
            Storage::disk('public')->delete($avatar);
        }
    }
}
