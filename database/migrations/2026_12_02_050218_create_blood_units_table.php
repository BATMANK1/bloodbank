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
        Schema::create('blood_units', function (Blueprint $table) {
            $table->id();
            $table->string('unit_number', 20)->unique();
            $table->foreignId('donation_id')->constrained()->restrictOnDelete();
            $table->foreignId('blood_type_id')->constrained()->restrictOnDelete();
            $table->string('component', 20);
            $table->unsignedSmallInteger('volume_ml');
            $table->dateTime('collected_at');
            $table->dateTime('expires_at')->index();
            $table->string('status', 20);
            $table->string('storage_location', 50)->nullable();
            $table->foreignId('blood_request_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('discarded_at')->nullable();
            $table->string('discard_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'component', 'blood_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_units');
    }
};
