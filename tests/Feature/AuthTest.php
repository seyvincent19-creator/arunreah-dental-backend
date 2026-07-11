<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->makeAdmin(['email' => 'admin@test.com']);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'email', 'role']]);
        $this->assertSame($user->id, $response->json('user.id'));
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $this->makeAdmin(['email' => 'admin@test.com']);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->makeAdmin(['email' => 'inactive@test.com', 'status' => 'inactive']);

        $response = $this->postJson('/api/login', [
            'email' => 'inactive@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(403);
    }

    public function test_authenticated_user_can_fetch_profile(): void
    {
        $user = $this->makeAdmin();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/profile');

        $response->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/profile')->assertStatus(401);
        $this->getJson('/api/doctors')->assertStatus(401);
    }

    public function test_user_can_change_password_with_correct_current_password(): void
    {
        $user = $this->makeAdmin();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/change-password', [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertOk();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_change_password_fails_with_wrong_current_password(): void
    {
        $user = $this->makeAdmin();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/change-password', [
            'current_password' => 'wrong-current',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertStatus(422);
    }
}
