<?php

namespace Tests\Feature;

use App\Mail\PasswordOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_view_and_update_profile(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'Nguyễn Văn An',
            'email' => 'an.nguyen@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
            'phone' => '0901234567',
            'address' => '123 Lê Lợi, Q1',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('user.email', 'an.nguyen@example.com')
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token', 'token_type', 'user']);

        $token = $registerResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Nguyễn Văn An');

        $this->withToken($token)
            ->putJson('/api/auth/me', [
                'name' => 'Nguyễn Văn Bình',
                'phone' => '0988888888',
            ])
            ->assertStatus(200)
            ->assertJsonPath('user.name', 'Nguyễn Văn Bình')
            ->assertJsonPath('user.phone', '0988888888');
    }

    public function test_customer_can_login_and_logout(): void
    {
        User::create([
            'name' => 'Khách hàng',
            'email' => 'customer@example.com',
            'password' => '123456',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'customer@example.com',
            'password' => '123456',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['token', 'token_type', 'user']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_customer_can_change_password_with_email_otp(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'Khách hàng OTP',
            'email' => 'otp@example.com',
            'password' => 'oldpass123',
            'role' => 'customer',
            'is_active' => true,
        ]);

        $token = $user->createToken('customer-token')->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/auth/password/otp', [
                'current_password' => 'oldpass123',
            ])
            ->assertStatus(200);

        $capturedOtp = null;
        Mail::assertSent(PasswordOtpMail::class, function (PasswordOtpMail $mail) use (&$capturedOtp, $user) {
            $capturedOtp = $mail->otp;

            return $mail->hasTo($user->email);
        });

        $this->assertNotNull($capturedOtp);

        $this->withToken($token)
            ->putJson('/api/auth/password', [
                'otp' => $capturedOtp,
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertStatus(200);

        $this->postJson('/api/auth/login', [
            'email' => 'otp@example.com',
            'password' => 'newpass123',
        ])->assertStatus(200);
    }

    public function test_admin_auth_and_route_protection(): void
    {
        User::create([
            'name' => 'Admin Chính',
            'email' => 'admin@example.com',
            'password' => 'admin123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $customer = User::create([
            'name' => 'Khách Thường',
            'email' => 'user@example.com',
            'password' => '123456',
            'role' => 'customer',
            'is_active' => true,
        ]);
        $customerToken = $customer->createToken('customer-token')->plainTextToken;

        // Unauthenticated -> 401
        $this->getJson('/api/admin/categories')->assertStatus(401);

        // Customer token -> 403
        $this->withToken($customerToken)
            ->getJson('/api/admin/categories')
            ->assertStatus(403);

        // Admin login -> 200
        $adminLogin = $this->postJson('/api/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'admin123',
        ])->assertStatus(200);

        $adminToken = $adminLogin->json('token');
        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)
            ->getJson('/api/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'admin');

        $this->withToken($adminToken)
            ->getJson('/api/admin/categories')
            ->assertStatus(200);

        // Admin creates another admin -> 201
        $this->withToken($adminToken)
            ->postJson('/api/admin/register', [
                'name' => 'Admin Phụ',
                'email' => 'admin2@example.com',
                'password' => '123456',
                'password_confirmation' => '123456',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.role', 'admin');

        // Locked account -> 403
        User::where('email', 'admin@example.com')->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)
            ->getJson('/api/admin/categories')
            ->assertStatus(403);

        // Re-enable and logout
        User::where('email', 'admin@example.com')->update(['is_active' => true]);
        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)
            ->postJson('/api/admin/logout')
            ->assertStatus(200);
    }
}
