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
        Schema::create('blood_type_compatibility', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_blood_type_id')->constrained('blood_types')->cascadeOnDelete();
            $table->foreignId('recipient_blood_type_id')->constrained('blood_types')->cascadeOnDelete();
            $table->string('component_group', 20);

            $table->unique(['donor_blood_type_id', 'recipient_blood_type_id', 'component_group'], 'blood_type_compatibility_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blood_type_compatibility');
    }
};
