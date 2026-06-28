<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('district_id')->constrained();
            $table->foreignId('address_id')->nullable()->constrained('customer_addresses')->nullOnDelete();
            $table->json('address_snapshot');
            $table->enum('status', ['pending', 'accepted', 'on_the_way', 'arrived', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->enum('payment_method', ['cod', 'online']);
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'pending_collection'])->default('pending');
            $table->string('razorpay_order_id', 100)->nullable();
            $table->string('razorpay_payment_id', 100)->nullable();
            $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0.00);
            $table->decimal('total_amount', 10, 2);
            $table->timestamp('scheduled_at');
            $table->boolean('no_provider_found')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('customer_id');
            $table->index('provider_id');
            $table->index('district_id');
            $table->index('status');
            $table->index('payment_status');
            $table->index('scheduled_at');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
