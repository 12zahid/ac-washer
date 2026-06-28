<?php

namespace App\Services;

use App\Jobs\SendSmsJob;
use App\Models\Otp;
use Illuminate\Support\Facades\Log;

class OtpService
{
    /**
     * Generate a 6-digit OTP, persist it, and dispatch an SMS.
     */
    public function generate(string $phone, string $type, ?int $orderId = null): Otp
    {
        // Invalidate any previous unused OTPs for this phone+type
        Otp::where('phone', $phone)
            ->where('type', $type)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = Otp::create([
            'phone'      => $phone,
            'code'       => $code,
            'type'       => $type,
            'order_id'   => $orderId,
            'expires_at' => now()->addMinutes(10),
        ]);

        $message = "Your AC Washer OTP is: {$code}. Valid for 10 minutes.";
        SendSmsJob::dispatch($phone, $message);

        return $otp;
    }

    /**
     * Verify an OTP. Returns true on success, false on wrong code, throws on expiry.
     *
     * @throws \App\Exceptions\OtpExpiredException
     */
    public function verify(string $phone, string $code, string $type): bool
    {
        $otp = Otp::where('phone', $phone)
            ->where('type', $type)
            ->whereNull('used_at')
            ->latest('created_at')
            ->first();

        if (! $otp) {
            return false;
        }

        if ($otp->expires_at->isPast()) {
            throw new \App\Exceptions\OtpExpiredException('OTP has expired.');
        }

        if ($otp->code !== $code) {
            return false;
        }

        $otp->update(['used_at' => now()]);

        return true;
    }
}
