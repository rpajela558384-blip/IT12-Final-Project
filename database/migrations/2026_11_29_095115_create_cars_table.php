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
        Schema::create('cars', function (Blueprint $table) {
            $table->id();
            $table->string('make');
            $table->string('model');
            $table->string('plate_number')->unique();
            $table->enum('transmission', ['Automatic', 'Manual'])->default('Automatic');
            $table->integer('seats');
            $table->enum('status', ['Available', 'Unavailable'])->default('Available');
            $table->enum('unavailable_reason', ['Maintenance', 'Personal Use'])->nullable();
            $table->boolean('is_disabled')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cars');
    }
};
