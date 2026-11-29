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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_id')->constrained('cars');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('waived_by')->nullable()->constrained('users');
            
            $table->string('customer_name');
            $table->string('customer_contact');
            $table->string('destination')->nullable();
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'Custom']);
            
            $table->dateTime('start_datetime');
            $table->dateTime('end_datetime');
            
            $table->enum('rental_type', ['Self-Drive', 'With Driver']);
            $table->string('driver_name')->nullable();
            
            $table->enum('status', ['Upcoming', 'Ongoing', 'Overdue', 'Finished', 'Cancelled', 'Needs Attention'])->default('Upcoming');
            
            $table->decimal('base_rate', 8, 2);
            $table->decimal('custom_rate', 8, 2)->nullable();
            $table->decimal('extra_charge_computed', 8, 2)->nullable();
            $table->boolean('is_waived')->default(false);
            $table->dateTime('actual_return_datetime')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
