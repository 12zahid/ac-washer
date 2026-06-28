<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;

class AuthService
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * Send OTP to the given phone number.
     */
    public function sendOtp(string $phone): void
    {
        $this->otpService->generate($phone, 'login');
    }

    /**
     * Verify OTP and issue a Sanctum token.
     *
     * @throws \App\Exceptions\OtpExpiredException
     */
    public function verifyOtp(string $phone, string $code, string $role): array
    {
        $verified = $this->otpService->verify($phone, $code, 'login');

        if (! $verified) {
            throw new \InvalidArgumentException('Invalid OTP code.');
        }

        $user = User::firstOrCreate(
            ['phone' => $phone],
            ['name' => 'User', 'role' => $role]
        );

        $token = $user->createToken('mobile-app')->plainTextToken;

        return [
            'token' => $token,
            'user'  => $user,
        ];
    }

    /**
     * Social login via Google, Apple, or Facebook.
     */
    public function socialLogin(string $provider, string $token, string $role): array
    {
        $socialUser = Socialite::driver($provider)->userFromToken($token);

        $user = User::firstOrCreate(
            [
                'social_provider' => $provider,
                'social_id'       => $socialUser->getId(),
            ],
            [
                'name'  => $socialUser->getName() ?? 'User',
                'email' => $socialUser->getEmail(),
                'role'  => $role,
            ]
        );

        $sanctumToken = $user->createToken('mobile-app')->plainTextToken;

        return [
            'token' => $sanctumToken,
            'user'  => $user,
        ];
    }

    /**
     * Logout: revoke the current token.
     */
    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }
}
