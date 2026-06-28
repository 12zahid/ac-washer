<?php

namespace Tests\Feature\Auth;

use App\Jobs\SendSmsJob;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OtpAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_send_returns_200_and_creates_otp_record(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/auth/otp/send', ['phone' => '9000000001']);

        $response->assertStatus(200)->assertJson(['message' => 'OTP sent successfully.']);
        $this->assertDatabaseHas('otps', ['phone' => '9000000001', 'type' => 'login']);
        Queue::assertPushed(SendSmsJob::class);
    }

    public function test_otp_send_requires_phone(): void
    {
        $response = $this->postJson('/api/auth/otp/send', []);
        $response->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_correct_otp_within_expiry_returns_token(): void
    {
        Queue::fake();

        $otp = Otp::create([
            'phone'      => '9000000002',
            'code'       => '123456',
            'type'       => 'login',
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->postJson('/api/auth/otp/verify', [
            'phone' => '9000000002',
            'code'  => '123456',
            'role'  => 'customer',
        ]);

        $response->assertStatus(200)->assertJsonStructure(['token', 'user']);
        $this->assertNotNull($response->json('token'));
    }

    public function test_incorrect_otp_returns_401(): void
    {
        Queue::fake();

        Otp::create([
            'phone'      => '9000000003',
            'code'       => '111111',
            'type'       => 'login',
            'expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->postJson('/api/auth/otp/verify', [
            'phone' => '9000000003',
            'code'  => '999999',
            'role'  => 'customer',
        ]);

        $response->assertStatus(401);
    }

    public function test_expired_otp_returns_401(): void
    {
        Queue::fake();

        Otp::create([
            'phone'      => '9000000004',
            'code'       => '222222',
            'type'       => 'login',
            'expires_at' => now()->subMinutes(1),
        ]);

        $response = $this->postJson('/api/auth/otp/verify', [
            'phone' => '9000000004',
            'code'  => '222222',
            'role'  => 'customer',
        ]);

        $response->assertStatus(401);
    }

    public function test_logout_revokes_token(): void
    {
        Queue::fake();

        $user  = User::factory()->customer()->create(['phone' => '9000000005']);
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertStatus(200);

        // Token should be deleted from personal_access_tokens table
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
