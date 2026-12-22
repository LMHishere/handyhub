<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Customer bookings of a provider's service. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();  // shown as "Removed service"
            $table->decimal('price', 8, 2);                      // price at the time of booking
            $table->date('date');
            $table->time('time');
            $table->string('phone', 20);
            $table->string('location', 200);
            $table->decimal('lat', 10, 7)->nullable();           // from "Use my current location"
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending');    // pending | accepted | rejected | completed | cancelled
            $table->json('history');                             // [{ status, at, note }]
            $table->timestamps();

            $table->index(['provider_id', 'date']);              // fast free-time-slot lookups
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
