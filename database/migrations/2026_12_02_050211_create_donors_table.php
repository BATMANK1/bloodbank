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
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('donor_code', 10)->unique();
            $table->char('national_id', 10)->unique();
            $table->foreignId('blood_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('gender', 10);
            $table->date('date_of_birth');
            $table->decimal('weight_kg', 5, 2);
            $table->string('city', 100)->index();
            $table->string('address')->nullable();
            $table->date('deferred_until')->nullable()->index();
            $table->string('deferral_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donors');
    }
};
