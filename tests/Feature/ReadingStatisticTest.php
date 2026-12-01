<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReadingStatisticTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_without_token_is_rejected(): void
    {
        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_retrieve_reading_statistics(): void
    {
        $user = User::factory()->create([
            'name'  => 'Test Reader',
            'email' => 'reader@talemark.com',
        ]);

        Sanctum::actingAs($user);

        // Tambah data user_books
        $now = Carbon::now();
        DB::table('user_books')->insert([
            [
                'user_id'      => $user->id,
                'book_id'      => 101,
                'status'       => 'completed',
                'current_page' => 320,
                'total_pages'  => 320,
                'finished_at'  => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'user_id'      => $user->id,
                'book_id'      => 102,
                'status'       => 'reading',
                'current_page' => 85,
                'total_pages'  => 250,
                'finished_at'  => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);

        // Tambah data reading_streaks
        DB::table('reading_streaks')->insert([
            'user_id'        => $user->id,
            'current_streak' => 5,
            'longest_streak' => 12,
            'last_read_date' => $now->toDateString(),
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $response = $this->getJson('/api/reading-statistics');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'user' => [
                        'id'   => $user->id,
                        'name' => 'Test Reader',
                    ],
                    'weekly' => [
                        'label'           => 'Minggu Ini',
                        'completed_books' => 1,
                    ],
                    'monthly' => [
                        'label'           => 'Bulan Ini',
                        'completed_books' => 1,
                    ],
                    'streak' => [
                        'current_streak' => 5,
                        'longest_streak' => 12,
                    ],
                ],
            ]);

        $this->assertEquals(405, $response->json('data.weekly.total_pages_read'));
    }

    public function test_user_id_query_parameter_tidak_bisa_dipakai_tanpa_token(): void
    {
        $user = User::factory()->create([
            'name'  => 'Offline Reader',
            'email' => 'offline@talemark.com',
        ]);

        $now = Carbon::now();
        DB::table('user_books')->insert([
            'user_id'      => $user->id,
            'book_id'      => 201,
            'status'       => 'completed',
            'current_page' => 150,
            'total_pages'  => 150,
            'finished_at'  => $now,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $response = $this->getJson('/api/reading-statistics?user_id='.$user->id);

        $response->assertStatus(401);
    }
}
