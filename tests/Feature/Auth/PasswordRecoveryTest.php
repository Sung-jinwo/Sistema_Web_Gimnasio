<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        Notification::fake();
    }

    public function test_administrator_can_receive_link_and_reset_password_once(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $this->post('/forgot-password', ['email' => $admin->email])->assertSessionHas('status');
        $token = null;
        Notification::assertSentTo($admin, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $this->get('/reset-password/'.$token.'?email='.urlencode($admin->email))->assertOk();
        $data = ['email' => $admin->email, 'token' => $token, 'password' => 'NuevaClave123!', 'password_confirmation' => 'NuevaClave123!'];
        $this->post('/reset-password', $data)->assertRedirect('/login')->assertSessionHas('status');
        $this->assertTrue(Hash::check('NuevaClave123!', $admin->fresh()->password));
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_other_roles_cannot_request_or_use_even_a_preexisting_token(): void
    {
        foreach (['Local', 'Redes', 'Asistencia'] as $role) {
            $employee = User::factory()->create();
            $employee->assignRole($role);
            $original = $employee->password;
            $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasErrors('email');
            Notification::assertNotSentTo($employee, ResetPassword::class);
            $token = Password::createToken($employee);
            $this->getJson('/reset-password/'.$token.'?email='.urlencode($employee->email))->assertUnprocessable();
            $this->postJson('/reset-password', ['email' => $employee->email, 'token' => $token, 'password' => 'OtraClave123!', 'password_confirmation' => 'OtraClave123!'])->assertUnprocessable();
            $this->assertSame($original, $employee->fresh()->password);
        }
    }

    public function test_removed_admin_role_blocks_a_link_already_issued(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Administrador');
        $token = Password::createToken($user);
        $user->syncRoles(['Local']);
        $this->postJson('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'OtraClave123!', 'password_confirmation' => 'OtraClave123!'])->assertUnprocessable();
        $this->assertFalse(Hash::check('OtraClave123!', $user->fresh()->password));
    }
}
