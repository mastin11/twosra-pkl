<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(404);
    }

    public function test_siswa_first_login_must_set_new_password_and_admin_can_reset_it(): void
    {
        $this->seed([RoleSeeder::class, MasterAkademikSeeder::class]);

        $siswaUser = User::where('username', '0084120001')->firstOrFail();
        $siswaUser->update(['must_change_password' => true]);

        // Siswa diarahkan ke halaman buat password baru saat mengakses dashboard
        $this->actingAs($siswaUser)->get('/siswa/dashboard')->assertRedirect('/buat-password');

        // Minimal 8 karakter wajib dipenuhi
        $this->actingAs($siswaUser)->post('/buat-password', [
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertSessionHasErrors('password');

        // Berhasil membuat password baru minimal 8 karakter
        $this->actingAs($siswaUser)->post('/buat-password', [
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/siswa/dashboard');

        $siswaUser->refresh();
        $this->assertFalse($siswaUser->must_change_password);
        $this->assertTrue(Hash::check('rahasia123', $siswaUser->password));

        // Admin mereset password siswa kembali ke NISN
        $admin = User::role('admin')->firstOrFail();
        $this->actingAs($admin)
            ->post("/admin/siswa/{$siswaUser->siswa->id}/reset-password")
            ->assertSessionHasNoErrors();

        $siswaUser->refresh();
        $this->assertTrue($siswaUser->must_change_password);
        $this->assertTrue(Hash::check('0084120001', $siswaUser->password));
    }
}
