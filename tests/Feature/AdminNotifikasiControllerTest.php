<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotifikasiControllerTest extends TestCase
{
    use RefreshDatabase;

    private function sesiAdmin(): array
    {
        $admin = Admin::create(['username' => 'penguji', 'password' => bcrypt('rahasia123')]);

        return ['admin_id' => $admin->id_admin];
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/siaran-notifikasi')->assertRedirect(route('admin.login'));
    }

    public function test_admin_dapat_mengirim_notifikasi(): void
    {
        $this->withSession($this->sesiAdmin())
            ->post('/admin/siaran-notifikasi', ['judul' => 'Info', 'isi_pesan' => 'Halo pembaca', 'jadwal' => 'sekarang'])
            ->assertRedirect(route('admin.siaran-notifikasi'));

        $this->assertDatabaseHas('notifikasi', ['judul' => 'Info']);
    }

    public function test_notifikasi_kosong_ditolak(): void
    {
        $this->withSession($this->sesiAdmin())
            ->post('/admin/siaran-notifikasi', [])
            ->assertSessionHasErrors(['judul', 'isi_pesan', 'jadwal']);

        $this->assertDatabaseCount('notifikasi', 0);
    }
}
