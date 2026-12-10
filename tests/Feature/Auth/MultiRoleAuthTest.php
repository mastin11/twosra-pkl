<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DudiSeeder;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\PeriodePlotingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiRoleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            MasterAkademikSeeder::class,
            DudiSeeder::class,
            PeriodePlotingSeeder::class,
        ]);
    }

    public function test_all_five_roles_redirect_to_their_respective_dashboards(): void
    {
        $cases = [
            ['login' => '0084120001', 'password' => '0084120001', 'target' => '/siswa/dashboard'],
            ['login' => '081234560001', 'password' => 'dudi1234', 'target' => '/dudi/monitoring'],
            ['login' => '198604222011011007', 'password' => 'smkn2sragen', 'target' => '/guru/dashboard'],
            ['login' => '198003122006041001', 'password' => 'smkn2sragen', 'target' => '/koordinator/dashboard'],
            ['login' => 'admin@smkn2sragen.sch.id', 'password' => 'smkn2sragen', 'target' => '/admin/overview'],
        ];

        foreach ($cases as $case) {
            $response = $this->post('/login', [
                'login' => $case['login'],
                'password' => $case['password'],
            ]);

            $response->assertRedirect($case['target']);
            $this->post('/logout');
        }
    }

    public function test_role_isolation_blocks_unauthorized_routes_with_403(): void
    {
        $siswa = User::where('username', '0084120001')->firstOrFail();

        $this->actingAs($siswa)->get('/admin/overview')->assertForbidden();
        $this->actingAs($siswa)->get('/koordinator/dashboard')->assertForbidden();
        $this->actingAs($siswa)->get('/dudi/monitoring')->assertForbidden();
        $this->actingAs($siswa)->get('/guru/dashboard')->assertForbidden();
        $this->actingAs($siswa)->get('/siswa/dashboard')->assertOk();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $siswa = User::where('username', '0084120001')->firstOrFail();
        $siswa->update(['is_active' => false]);

        $response = $this->post('/login', [
            'login' => '0084120001',
            'password' => '0084120001',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_koordinator_scope_middleware_resolves_jurusan_id(): void
    {
        $koordinator = User::where('username', '198003122006041001')->firstOrFail();

        $response = $this->actingAs($koordinator)->get('/koordinator/dashboard');

        $response->assertOk();
        $this->assertNotNull($koordinator->koordinatorJurusanId());
    }
}
