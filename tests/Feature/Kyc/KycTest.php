<?php

namespace Tests\Feature\Kyc;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KycTest extends TestCase
{
    use RefreshDatabase;

    public function test_kyc_upload_sets_pending_status(): void
    {
        Queue::fake();
        Storage::fake('s3');

        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->unverified()->create(['user_id' => $provider->id]);

        $response = $this->withToken($provider->createToken('t')->plainTextToken)
            ->postJson('/api/provider/kyc', [
                'govt_id' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
                'photo'   => UploadedFile::fake()->image('photo.jpg'),
            ]);

        $response->assertStatus(200)->assertJson(['kyc_status' => 'pending']);
        $this->assertDatabaseHas('provider_profiles', ['user_id' => $provider->id, 'kyc_status' => 'pending']);
    }

    public function test_admin_approve_sets_verified_and_notifies(): void
    {
        Queue::fake();

        $admin    = User::factory()->admin()->create();
        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->pending()->create(['user_id' => $provider->id]);

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/providers/{$provider->id}/kyc", ['status' => 'verified'])
            ->assertStatus(200);

        $this->assertDatabaseHas('provider_profiles', ['user_id' => $provider->id, 'kyc_status' => 'verified']);
        $this->assertDatabaseHas('notifications', ['user_id' => $provider->id, 'type' => 'kyc.approved']);
    }

    public function test_admin_reject_sets_rejected_with_reason_and_notifies(): void
    {
        Queue::fake();

        $admin    = User::factory()->admin()->create();
        $provider = User::factory()->provider()->create();
        ProviderProfile::factory()->pending()->create(['user_id' => $provider->id]);

        $this->withToken($admin->createToken('t')->plainTextToken)
            ->patchJson("/api/admin/providers/{$provider->id}/kyc", [
                'status' => 'rejected',
                'reason' => 'Document unclear',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('provider_profiles', [
            'user_id'                => $provider->id,
            'kyc_status'             => 'rejected',
            'kyc_rejection_reason'   => 'Document unclear',
        ]);
        $this->assertDatabaseHas('notifications', ['user_id' => $provider->id, 'type' => 'kyc.rejected']);
    }
}
