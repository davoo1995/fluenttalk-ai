<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post('/admin/usuarios', [
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo@gof.com.mx',
            'password' => 'password123',
            'role' => 'user',
            'profile' => 'basic',
            'response_style' => 'tutor',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'nuevo@gof.com.mx', 'role' => 'user']);
    }

    public function test_a_regular_user_cannot_access_the_admin_panel(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/admin/usuarios');

        $response->assertForbidden();
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->delete("/admin/usuarios/{$admin->id}");

        $response->assertStatus(422);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
