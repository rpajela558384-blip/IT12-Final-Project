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
        Schema::table('bookings', function (Blueprint $table) {
            $table->enum('id_type', ['Driver License', 'Passport', 'UMID', 'PhilHealth', 'Postal', 'Voter', 'PRC', 'Other'])->nullable();
            $table->string('id_number')->nullable();
            $table->string('id_image_path')->nullable();
            $table->boolean('agreement_signed')->default(false);
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('destination_acknowledged')->default(false);
            $table->unsignedInteger('return_mileage')->nullable();
            $table->text('return_condition')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['signed_by']);
            $table->dropColumn([
                'id_type',
                'id_number',
                'id_image_path',
                'agreement_signed',
                'signed_at',
                'signed_by',
                'destination_acknowledged',
                'return_mileage',
                'return_condition',
            ]);
        });
    }
};
