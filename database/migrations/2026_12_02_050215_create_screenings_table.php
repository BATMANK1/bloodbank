<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('tested_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('tested_at');
            $table->foreignId('blood_type_id')->constrained()->restrictOnDelete();
            $table->boolean('hiv')->default(false);
            $table->boolean('hbv')->default(false);
            $table->boolean('hcv')->default(false);
            $table->boolean('syphilis')->default(false);
            $table->boolean('malaria')->default(false);
            $table->string('result', 10)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('screenings');
    }
};
