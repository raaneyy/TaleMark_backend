<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\FeedPost;
use App\Models\PostComment;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pastikan pengguna contoh tersedia (tanpa menimpa password yang sudah ada)
        $calvin = User::firstOrCreate(
            ['email' => 'calvin@gmail.com'],
            [
                'name' => 'calvin',
                'username' => 'agussmahtuah',
                'password' => Hash::make('password123'),
                'status_akun' => 'aktif',
                'bio' => 'Collecting editions, marginalia, and quiet hours.',
                'is_verified' => true,
            ]
        );

        $calvinUpdates = [];
        if (! $calvin->username) {
            $calvinUpdates['username'] = 'agussmahtuah';
        }
        if (! $calvin->bio) {
            $calvinUpdates['bio'] = 'Collecting editions, marginalia, and quiet hours.';
        }
        if (! $calvin->is_verified) {
            $calvinUpdates['is_verified'] = true;
        }
        if ($calvinUpdates !== []) {
            $calvin->update($calvinUpdates);
        }

        $agustina = User::firstOrCreate(
            ['email' => 'agustina@talemark.id'],
            [
                'name' => 'Agustina',
                'username' => 'agustina',
                'password' => Hash::make('password123'),
                'status_akun' => 'aktif',
                'bio' => 'Pecinta sastra Indonesia dan catatan pinggir.',
                'is_verified' => true,
            ]
        );

        // Pastikan seluruh pengguna lain di DB memiliki username
        User::whereNull('username')->get()->each(function (User $u): void {
            $u->update(['username' => User::generateUniqueUsername($u->name)]);
        });

        // 2. Relasi Follow
        $calvin->following()->syncWithoutDetaching([$agustina->id]);
        $agustina->following()->syncWithoutDetaching([$calvin->id]);

        // 3. Pastikan buku Bumi Manusia tersedia di tabel `buku`
        $bumiManusia = Book::where('book_name', 'Bumi Manusia')
            ->orWhere('isbn', '9789799731234')
            ->first();

        if (! $bumiManusia) {
            $bumiManusia = Book::create([
                'isbn' => '9789799731234',
                'book_name' => 'Bumi Manusia',
                'author' => 'Pramoedya Ananta Toer',
                'release_date' => '1980-08-25',
                'page' => 535,
                'country' => 'Indonesia',
                'genre' => 'Sejarah',
                'cover' => 'assets/images/bumi_manusia.jpg',
                'status_validasi' => 'valid',
            ]);
        }

        if (! $bumiManusia->cover) {
            $bumiManusia->update(['cover' => 'assets/images/bumi_manusia.jpg']);
        }

        if (Schema::hasTable('review')) {
            DB::table('review')->updateOrInsert(
                ['id_user' => $agustina->id, 'id_buku' => $bumiManusia->id_buku],
                ['rating' => 5, 'review' => 'Karya sastra klasik Indonesia yang luar biasa.']
            );
        }

        if (Schema::hasTable('library')) {
            $finishedStatus = 'sudah';
            if (DB::getDriverName() === 'mysql') {
                $statusCol = DB::selectOne("SHOW COLUMNS FROM `library` LIKE 'status_baca'");
                if ($statusCol && str_contains((string) $statusCol->Type, "'selesai'")) {
                    $finishedStatus = 'selesai';
                }
            }

            $libraryData = ['status_baca' => $finishedStatus];
            if (Schema::hasColumn('library', 'current_page')) {
                $libraryData['current_page'] = 535;
            }
            if (Schema::hasColumn('library', 'finished_at')) {
                $libraryData['finished_at'] = now();
            }

            DB::table('library')->updateOrInsert(
                ['id_user' => $calvin->id, 'id_buku' => $bumiManusia->id_buku],
                $libraryData
            );
        }

        // 4. Seed Postingan Feed
        $postFinished = FeedPost::firstOrCreate(
            [
                'user_id' => $agustina->id,
                'book_id' => $bumiManusia->id_buku,
                'activity_type' => 'finished_book',
            ],
            [
                'page_number' => 112,
                'rating' => 5.0,
                'caption' => 'Buku yang sangat membuka mata tentang sejarah dan budaya Indonesia. Sangat direkomendasikan untuk dibaca.',
                'visibility' => 'public',
                'shares_count' => 4,
            ]
        );

        FeedPost::updateOrCreate(
            [
                'user_id' => $agustina->id,
                'book_id' => $bumiManusia->id_buku,
                'activity_type' => 'shared_notes',
            ],
            [
                'page_number' => 112,
                'caption' => 'Catatan penting tentang bagaimana Minke memandang kemajuan dan kemanusiaan.',
                'marginalia' => 'Penting untuk memahami konteks sejarah agar tidak mengulang kesalahan yang sama.',
                'visibility' => 'public',
            ]
        );

        FeedPost::firstOrCreate(
            [
                'user_id' => $calvin->id,
                'book_id' => $bumiManusia->id_buku,
                'activity_type' => 'finished_book',
            ],
            [
                'page_number' => 535,
                'rating' => 5.0,
                'caption' => 'Akhirnya menamatkan Bumi Manusia. Salah satu karya sastra terbaik sepanjang masa.',
                'visibility' => 'public',
            ]
        );

        // 5. Seed Like, Bookmark & Komentar
        $postFinished->likes()->syncWithoutDetaching([$calvin->id]);
        $postFinished->bookmarks()->syncWithoutDetaching([$calvin->id]);

        if ($postFinished->comments()->count() === 0) {
            PostComment::create([
                'feed_post_id' => $postFinished->id,
                'user_id' => $calvin->id,
                'body' => 'Setuju banget! Bagian Nyai Ontosoroh sangat berkesan.',
            ]);
        }

        // 6. Seed Notifikasi untuk Calvin
        UserNotification::firstOrCreate(
            [
                'user_id' => $calvin->id,
                'actor_id' => $agustina->id,
                'type' => 'follow',
            ],
            [
                'title' => 'Agustina mulai mengikuti Anda',
                'body' => '@agustina sekarang mengikuti aktivitas membaca Anda.',
            ]
        );
    }
}
