<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate', [
            '--path' => 'database/migrations/0001_01_01_000000_create_users_table.php',
        ]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_10_30_082711_create_personal_access_tokens_table.php',
        ]);
    }

    public function test_user_can_register_and_receive_sanctum_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'ces',
            'email' => 'cesterani@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil',
                'user' => [
                    'name' => 'ces',
                    'email' => 'cesterani@gmail.com',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'token',
                'user' => ['id', 'name', 'email'],
            ]);

        $user = User::where('email', 'cesterani@gmail.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('password123', $user->password));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_register_fails_when_email_is_already_registered(): void
    {
        User::factory()->create([
            'email' => 'cesterani@gmail.com',
        ]);

        $response = $this->postJson('/api/register', [
            'name' => 'ces',
            'email' => 'cesterani@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath(
                'errors.email.0',
                'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk.'
            );
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'reader@talemark.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'reader@talemark.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil',
                'user' => [
                    'email' => 'reader@talemark.com',
                ],
            ])
            ->assertJsonStructure(['token']);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'reader@talemark.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'reader@talemark.com',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi tidak cocok.');
    }

    public function test_user_can_login_with_google_id_token(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'email' => 'googleuser@talemark.com',
                'name' => 'Google Reader',
                'sub' => 'google-sub-123',
            ], 200),
        ]);

        $response = $this->postJson('/api/login/google', [
            'id_token' => 'valid-google-id-token',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login Google berhasil',
                'user' => [
                    'name' => 'Google Reader',
                    'email' => 'googleuser@talemark.com',
                ],
            ])
            ->assertJsonStructure(['token']);

        $this->assertDatabaseHas('users', [
            'email' => 'googleuser@talemark.com',
            'name' => 'Google Reader',
        ]);
    }

    public function test_authenticated_user_can_logout_and_revoke_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('talemark-mobile')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/logout');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_authenticated_user_can_change_password_and_revoke_other_tokens(): void
    {
        $user = User::factory()->create([
            'password' => 'oldpassword',
        ]);

        $currentToken = $user->createToken('device-1');
        $otherToken = $user->createToken('device-2');

        $response = $this->withToken($currentToken->plainTextToken)
            ->postJson('/api/ubah-kata-sandi', [
                'kata_sandi_lama' => 'oldpassword',
                'kata_sandi_baru' => 'newpassword123',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Kata sandi berhasil diubah.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $currentToken->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $otherToken->accessToken->id,
        ]);
    }

    public function test_change_password_rejects_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'oldpassword',
        ]);

        $token = $user->createToken('device-1')->plainTextToken;

        $response = $this->withToken($token)
            ->postJson('/api/ubah-kata-sandi', [
                'kata_sandi_lama' => 'wrongpassword',
                'kata_sandi_baru' => 'newpassword123',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['kata_sandi_lama'])
            ->assertJsonPath('errors.kata_sandi_lama.0', 'Kata sandi saat ini tidak sesuai.');
    }

    public function test_change_password_requires_authentication(): void
    {
        $response = $this->postJson('/api/ubah-kata-sandi', [
            'kata_sandi_lama' => 'oldpassword',
            'kata_sandi_baru' => 'newpassword123',
        ]);

        $response->assertStatus(401);
    }
}
