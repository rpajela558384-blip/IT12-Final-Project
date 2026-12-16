<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('return_fuel_level', ['Full', '3/4', '1/2', '1/4', 'Empty'])->nullable();
            $table->enum('return_cleanliness', ['Clean', 'Needs Wash', 'Dirty'])->nullable();
            $table->text('return_damage_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'return_fuel_level',
                'return_cleanliness',
                'return_damage_notes',
            ]);
        });
    }
};
