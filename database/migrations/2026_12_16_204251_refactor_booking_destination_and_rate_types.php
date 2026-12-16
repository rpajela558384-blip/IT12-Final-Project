<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'Custom', 'Other'])->change();
            $table->enum('rate_type', ['Standard', 'Fixed', 'Bracketed'])->nullable()->change();
        });

        DB::table('bookings')
            ->where('destination_type', 'Custom')
            ->update(['destination_type' => 'Other']);
        DB::table('bookings')
            ->where('destination_type', 'Other')
            ->whereNull('rate_type')
            ->update(['rate_type' => 'Fixed']);
        DB::table('bookings')
            ->whereNull('rate_type')
            ->update(['rate_type' => 'Standard']);
        DB::table('bookings')
            ->where('rate_type', 'Fixed')
            ->whereNotNull('custom_rate')
            ->update(['base_rate' => DB::raw('custom_rate')]);
        DB::table('bookings')
            ->where('rate_type', 'Bracketed')
            ->whereNotNull('custom_rate')
            ->get(['id', 'custom_rate', 'start_datetime', 'end_datetime'])
            ->each(static function (object $booking): void {
                $durationHours = (strtotime($booking->end_datetime) - strtotime($booking->start_datetime)) / 3600;
                DB::table('bookings')
                    ->where('id', $booking->id)
                    ->update(['base_rate' => (float) $booking->custom_rate * ceil($durationHours / 12)]);
            });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'Other'])->change();
            $table->enum('rate_type', ['Standard', 'Fixed', 'Bracketed'])->default('Standard')->change();
            $table->text('destination')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'Custom', 'Other'])->change();
            $table->enum('rate_type', ['Standard', 'Fixed', 'Bracketed'])->nullable()->default(null)->change();
        });

        DB::table('bookings')
            ->where('destination_type', 'Other')
            ->update(['destination_type' => 'Custom']);
        DB::table('bookings')
            ->where('rate_type', 'Standard')
            ->update(['rate_type' => null]);
        DB::table('bookings')
            ->where('rate_type', 'Fixed')
            ->update(['base_rate' => 0]);

        Schema::table('bookings', function (Blueprint $table): void {
            $table->enum('destination_type', ['Within Davao', 'Outside Davao', 'Custom'])->change();
            $table->enum('rate_type', ['Fixed', 'Bracketed'])->nullable()->change();
            $table->string('destination')->nullable()->change();
        });
    }
};
