<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('state_id')->constrained()->cascadeOnDelete();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->enum('ac_type', ['window', 'split', 'cassette']);
            $table->enum('tonnage', ['1.0', '1.5', '2.0']);
            $table->decimal('unit_price', 10, 2);
            $table->timestamps();
            $table->unique(['district_id', 'ac_type', 'tonnage']);
            $table->index('state_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
