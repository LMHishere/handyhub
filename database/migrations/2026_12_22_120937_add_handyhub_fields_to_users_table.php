<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Adds HandyHub's account fields to Laravel's users table. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer');     // admin | provider | customer
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('active');     // active | suspended

            // Provider-only fields
            $table->string('business_name')->nullable();
            $table->string('location')->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar')->nullable();                // image path
            $table->boolean('approved')->default(false);         // admin approves new providers
            $table->json('availability')->nullable();            // { days, start, end, slotMinutes, blockedDates }
            $table->json('gallery')->nullable();                 // list of image paths
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'phone', 'status', 'business_name', 'location',
                'bio', 'avatar', 'approved', 'availability', 'gallery',
            ]);
        });
    }
};
