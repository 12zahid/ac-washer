<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('kyc_status', ['unverified', 'pending', 'verified', 'rejected'])->default('unverified');
            $table->text('kyc_rejection_reason')->nullable();
            $table->string('govt_id_url', 500)->nullable();
            $table->string('photo_url', 500)->nullable();
            $table->boolean('is_online')->default(false);
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->integer('total_reviews')->default(0);
            $table->timestamps();
            $table->index('kyc_status');
            $table->index('is_online');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_profiles');
    }
};
