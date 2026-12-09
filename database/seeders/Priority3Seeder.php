<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Quote;
use App\Models\ReadingSession;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class Priority3Seeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Katalog Buku ke tabel `buku` untuk Scanner Barcode/ISBN (F006)
        $books = [
            [
                'isbn' => '9786020324784',
                'book_name' => 'Hujan',
                'author' => 'Tere Liye',
                'release_date' => '2016-01-01',
                'page' => 320,
                'country' => 'Indonesia',
                'genre' => 'Fiksi',
                'cover' => 'assets/images/hujan.jpeg',
                'status_validasi' => 'valid',
            ],
            [
                'isbn' => '9789792219463',
                'book_name' => 'Laskar Pelangi',
                'author' => 'Andrea Hirata',
                'release_date' => '2005-09-01',
                'page' => 529,
                'country' => 'Indonesia',
                'genre' => 'Fiksi',
                'cover' => null,
                'status_validasi' => 'valid',
            ],
            [
                'isbn' => '9789799731234',
                'book_name' => 'Bumi Manusia',
                'author' => 'Pramoedya Ananta Toer',
                'release_date' => '1980-08-25',
                'page' => 535,
                'country' => 'Indonesia',
                'genre' => 'Sejarah',
                'cover' => 'assets/images/bumi_manusia.jpg',
                'status_validasi' => 'valid',
            ],
            [
                'isbn' => '9780143105244',
                'book_name' => 'The Metamorphosis',
                'author' => 'Franz Kafka',
                'release_date' => '1915-01-01',
                'page' => 224,
                'country' => 'Austria-Hungary',
                'genre' => 'Klasik',
                'cover' => null,
                'status_validasi' => 'valid',
            ],
            [
                'isbn' => '9780679720201',
                'book_name' => 'The Stranger',
                'author' => 'Albert Camus',
                'release_date' => '1942-01-01',
                'page' => 123,
                'country' => 'Prancis',
                'genre' => 'Filsafat',
                'cover' => null,
                'status_validasi' => 'valid',
            ],
            [
                'isbn' => '9780156027601',
                'book_name' => 'Blindness',
                'author' => 'José Saramago',
                'release_date' => '1995-01-01',
                'page' => 352,
                'country' => 'Portugal',
                'genre' => 'Fiksi',
                'cover' => null,
                'status_validasi' => 'valid',
            ],
        ];

        foreach ($books as $b) {
            Book::updateOrCreate(['isbn' => $b['isbn']], $b);
        }

        // 2. Seed Kutipan Favorit (F016)
        $quotes = [
            [
                'book_title' => 'Hujan',
                'author' => 'Tere Liye',
                'label' => 'ENDING',
                'text' => 'Bukan seberapa lama umat manusia bisa bertahan hidup sebagai ukuran kebahagiaan, tapi seberapa besar kemampuan mereka memeluk erat-erat semua hal menyakitkan yang mereka alami.',
                'cover_asset' => 'assets/images/hujan.jpeg',
                'is_favorite' => true,
            ],
            [
                'book_title' => 'Hujan',
                'author' => 'Tere Liye',
                'label' => 'HALAMAN 77',
                'text' => 'Jangan pernah menyesal mengenal seseorang dalam hidupmu. Karena dalam setiap pengalaman buruk, ada pelajaran yang bisa diambil.',
                'cover_asset' => 'assets/images/hujan.jpeg',
                'is_favorite' => true,
            ],
            [
                'book_title' => 'Aldebaran',
                'author' => 'Tere Liye',
                'label' => 'PEMBUKA',
                'text' => 'Ketika seseorang memutuskan untuk pergi, biarkan dia pergi. Takdirmu tidak pernah bergantung pada siapapun yang meninggalkanmu.',
                'cover_asset' => 'assets/images/aldebaran.jpeg',
                'is_favorite' => true,
            ],
            [
                'book_title' => 'The Stranger',
                'author' => 'Albert Camus',
                'label' => 'HALAMAN 112',
                'text' => 'In the depth of winter, I finally learned that within me there lay an invincible summer.',
                'cover_asset' => null,
                'is_favorite' => false,
            ],
            [
                'book_title' => 'Invisible Cities',
                'author' => 'Italo Calvino',
                'label' => 'HALAMAN 55',
                'text' => 'Kota-kota, seperti mimpi, dibangun dari keinginan dan ketakutan.',
                'cover_asset' => null,
                'is_favorite' => true,
            ],
            [
                'book_title' => 'The Myth of Sisyphus',
                'author' => 'Albert Camus',
                'label' => 'PENUTUP',
                'text' => 'One must imagine Sisyphus happy.',
                'cover_asset' => null,
                'is_favorite' => false,
            ],
        ];

        foreach ($quotes as $q) {
            Quote::updateOrCreate(
                ['book_title' => $q['book_title'], 'text' => $q['text']],
                $q
            );
        }

        // 3. Seed Sesi Membaca Minggu Ini (F013 & F014)
        $now = Carbon::now();
        $startOfWeek = $now->copy()->startOfWeek();

        $sessions = [
            ['day_offset' => 0, 'book' => 'Hujan', 'minutes' => 35, 'pages' => 30],
            ['day_offset' => 1, 'book' => 'Hujan', 'minutes' => 50, 'pages' => 45],
            ['day_offset' => 2, 'book' => 'The Stranger', 'minutes' => 20, 'pages' => 18],
            ['day_offset' => 3, 'book' => 'The Stranger', 'minutes' => 40, 'pages' => 35],
            ['day_offset' => 4, 'book' => 'Aldebaran', 'minutes' => 60, 'pages' => 55],
            ['day_offset' => 5, 'book' => 'Aldebaran', 'minutes' => 30, 'pages' => 28],
            ['day_offset' => 6, 'book' => 'Invisible Cities', 'minutes' => 45, 'pages' => 36],
        ];

        foreach ($sessions as $s) {
            ReadingSession::updateOrCreate(
                [
                    'book_title' => $s['book'],
                    'session_date' => $startOfWeek->copy()->addDays($s['day_offset'])->toDateString(),
                ],
                [
                    'author' => 'Penulis',
                    'duration_seconds' => $s['minutes'] * 60,
                    'pages_read' => $s['pages'],
                ]
            );
        }
    }
}
