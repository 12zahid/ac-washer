<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class KycService
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    /**
     * Upload KYC documents and set status to pending.
     */
    public function submit(User $provider, UploadedFile $govtIdFile, UploadedFile $photoFile): void
    {
        // Old AWS/S3 approach (kept for later use):
        // $govtIdPath = Storage::disk('s3')->putFile("kyc/{$provider->id}/govt_id", $govtIdFile);
        // $photoPath  = Storage::disk('s3')->putFile("kyc/{$provider->id}/photo", $photoFile);
        // 'govt_id_url' => Storage::disk('s3')->url($govtIdPath),
        // 'photo_url'   => Storage::disk('s3')->url($photoPath),

        // For local/dev, store on a local disk (no AWS required).
        // Set `KYC_FILESYSTEM_DISK=s3` later when you configure AWS.
        $disk = env('KYC_FILESYSTEM_DISK', 'kyc');
        $storage = Storage::disk($disk);

        $govtIdPath = $storage->putFile("kyc/{$provider->id}/govt_id", $govtIdFile);
        $photoPath  = $storage->putFile("kyc/{$provider->id}/photo", $photoFile);

        $provider->providerProfile()->updateOrCreate(
            ['user_id' => $provider->id],
            [
                'govt_id_url' => $storage->url($govtIdPath),
                'photo_url'   => $storage->url($photoPath),
                'kyc_status'  => 'pending',
            ]
        );
    }

    /**
     * Admin approves KYC.
     */
    public function approve(User $provider): void
    {
        $provider->providerProfile()->update(['kyc_status' => 'verified']);

        $this->notificationService->send(
            $provider,
            'kyc.approved',
            'KYC Approved',
            'Your KYC has been verified. You can now accept orders.',
            []
        );
    }

    /**
     * Admin rejects KYC with a reason.
     */
    public function reject(User $provider, string $reason): void
    {
        $provider->providerProfile()->update([
            'kyc_status'             => 'rejected',
            'kyc_rejection_reason'   => $reason,
        ]);

        $this->notificationService->send(
            $provider,
            'kyc.rejected',
            'KYC Rejected',
            "Your KYC was rejected. Reason: {$reason}",
            []
        );
    }
}
