<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_rates', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'System'])->change();
            $table->enum('duration_bracket', ['Under 12 Hours', '12-24 Hours', 'Grace Period', 'Late Fee'])->change();
        });

        $timestamp = now();

        foreach (DB::table('cars')->pluck('id') as $carId) {
            DB::table('car_rates')->updateOrInsert(
                [
                    'car_id' => $carId,
                    'destination_type' => 'System',
                    'duration_bracket' => 'Grace Period',
                ],
                ['amount' => 2, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            );
            DB::table('car_rates')->updateOrInsert(
                [
                    'car_id' => $carId,
                    'destination_type' => 'System',
                    'duration_bracket' => 'Late Fee',
                ],
                ['amount' => 100, 'created_at' => $timestamp, 'updated_at' => $timestamp],
            );
        }
    }

    public function down(): void
    {
        DB::table('car_rates')
            ->where('destination_type', 'System')
            ->whereIn('duration_bracket', ['Grace Period', 'Late Fee'])
            ->delete();

        Schema::table('car_rates', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao'])->change();
            $table->enum('duration_bracket', ['Under 12 Hours', '12-24 Hours'])->change();
        });
    }
};
