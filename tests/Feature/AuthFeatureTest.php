<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_redirected_to_admin(): void
    {
        $response = $this->post('/register', [
            'name' => '山田 太郎',
            'email' => 'register@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/admin');

        $this->assertAuthenticated();

        $user = User::where('email', 'register@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('山田 太郎', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_registration_rejects_short_password(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '山田 太郎',
            'email' => 'short@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', [
            'email' => 'short@example.com',
        ]);
    }

    public function test_registration_rejects_password_confirmation_mismatch(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '山田 太郎',
            'email' => 'mismatch@example.com',
            'password' => 'password',
            'password_confirmation' => 'different-password',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', [
            'email' => 'mismatch@example.com',
        ]);
    }

    public function test_user_can_login_and_invalid_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
        ]);

        $successResponse = $this->post('/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        $successResponse->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout');

        $this->assertGuest();

        $failedResponse = $this->from('/login')->post('/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ]);

        $failedResponse->assertRedirect('/login')
            ->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }
}
