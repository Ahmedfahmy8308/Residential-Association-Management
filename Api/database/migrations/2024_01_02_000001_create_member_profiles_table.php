<?php

/**
 * ==========================================================
 * Migration: Create Member Profiles Table
 * ==========================================================
 * Extended profile information for association members.
 * Each user (member role) has one profile with unit/apartment
 * details, family info, and membership status.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Unit / Apartment details
            $table->string('unit_number');        // e.g., "A-101"
            $table->string('building')->nullable(); // Building name/number
            $table->integer('floor')->nullable();

            // Personal details
            $table->string('national_id')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->integer('family_members')->default(1);
            $table->text('address')->nullable();

            // Membership info
            $table->enum('membership_status', [
                'active', 'inactive', 'suspended'
            ])->default('active');
            $table->date('move_in_date')->nullable();
            $table->date('move_out_date')->nullable();

            $table->timestamps();

            // Indexes
            $table->unique('user_id'); // One profile per user
            $table->index('unit_number');
            $table->index('membership_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_profiles');
    }
};
