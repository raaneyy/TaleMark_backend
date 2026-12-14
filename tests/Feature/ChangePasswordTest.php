<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        $usersMigration = require database_path('migrations/0001_01_01_000000_create_users_table.php');
        $usersMigration->up();

        $sanctumMigration = require database_path('migrations/2026_10_30_082711_create_personal_access_tokens_table.php');
        $sanctumMigration->up();

        $statusAkunMigration = require database_path('migrations/2026_12_07_100000_add_status_akun_to_users_table.php');
        $statusAkunMigration->up();
    }

    public function test_pengguna_belum_login_ditolak_dengan_http_401(): void
    {
        $response = $this->postJson('/api/user/change-password', [
            'current_password' => 'PasswordLama123',
            'new_password' => 'PasswordBaru123',
            'new_password_confirmation' => 'PasswordBaru123',
        ]);

        $response->assertUnauthorized();
    }

    public function test_pengguna_dapat_mengubah_kata_sandi_dan_login_dengan_password_baru(): void
    {
        $user = User::factory()->create([
            'email' => 'pembaca@talemark.test',
            'password' => Hash::make('PasswordLama123'),
        ]);
        $oldHash = $user->password;
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'current_password' => 'PasswordLama123',
                'new_password' => 'PasswordBaru123',
                'new_password_confirmation' => 'PasswordBaru123',
            ]);

        $response->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diperbarui.',
                'data' => [],
            ]);

        $user->refresh();
        $this->assertNotSame($oldHash, $user->password);
        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertFalse(Hash::check('PasswordLama123', $user->password));

        $loginNew = $this->postJson('/api/login', [
            'email' => 'pembaca@talemark.test',
            'password' => 'PasswordBaru123',
        ]);
        $loginNew->assertOk()->assertJsonPath('success', true);

        $loginOld = $this->postJson('/api/login', [
            'email' => 'pembaca@talemark.test',
            'password' => 'PasswordLama123',
        ]);
        $loginOld->assertUnprocessable();
    }

    public function test_gagal_jika_password_lama_salah(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordLama123'),
        ]);
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'current_password' => 'PasswordSalah123',
                'new_password' => 'PasswordBaru123',
                'new_password_confirmation' => 'PasswordBaru123',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'current_password' => 'Kata sandi lama tidak sesuai.',
            ]);

        $this->assertTrue(Hash::check('PasswordLama123', $user->fresh()->password));
    }

    public function test_gagal_jika_password_baru_kurang_dari_8_karakter(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordLama123'),
        ]);
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'current_password' => 'PasswordLama123',
                'new_password' => 'Pendek1',
                'new_password_confirmation' => 'Pendek1',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'new_password' => 'Kata sandi baru minimal 8 karakter.',
            ]);

        $this->assertTrue(Hash::check('PasswordLama123', $user->fresh()->password));
    }

    public function test_gagal_jika_konfirmasi_password_tidak_cocok(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordLama123'),
        ]);
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'current_password' => 'PasswordLama123',
                'new_password' => 'PasswordBaru123',
                'new_password_confirmation' => 'TidakCocok123',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'new_password' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);

        $this->assertTrue(Hash::check('PasswordLama123', $user->fresh()->password));
    }

    public function test_gagal_jika_password_baru_sama_dengan_password_lama(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('PasswordLama123'),
        ]);
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'current_password' => 'PasswordLama123',
                'new_password' => 'PasswordLama123',
                'new_password_confirmation' => 'PasswordLama123',
            ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'new_password' => 'Kata sandi baru tidak boleh sama dengan kata sandi lama.',
            ]);

        $this->assertTrue(Hash::check('PasswordLama123', $user->fresh()->password));
    }

    public function test_mengabaikan_user_id_dari_request_dan_hanya_mengubah_akun_terautentikasi(): void
    {
        $actor = User::factory()->create([
            'password' => Hash::make('PasswordActor123'),
        ]);
        $otherUser = User::factory()->create([
            'password' => Hash::make('PasswordLain123'),
        ]);
        $token = $actor->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/user/change-password', [
                'user_id' => $otherUser->id,
                'current_password' => 'PasswordActor123',
                'new_password' => 'PasswordBaruActor123',
                'new_password_confirmation' => 'PasswordBaruActor123',
            ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('PasswordBaruActor123', $actor->fresh()->password));
        $this->assertTrue(Hash::check('PasswordLain123', $otherUser->fresh()->password));
    }
}
