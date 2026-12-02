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
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->constrained()->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('donated_at')->index();
            $table->string('donation_type', 20)->index();
            $table->unsignedSmallInteger('volume_ml');
            $table->decimal('hemoglobin', 4, 1);
            $table->unsignedSmallInteger('systolic');
            $table->unsignedSmallInteger('diastolic');
            $table->unsignedSmallInteger('pulse');
            $table->decimal('temperature', 3, 1);
            $table->decimal('weight_kg', 5, 2);
            $table->string('status', 20)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['donor_id', 'status', 'donated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
