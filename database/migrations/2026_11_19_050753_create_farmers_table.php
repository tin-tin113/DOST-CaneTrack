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
        Schema::create('farmers', function (Blueprint $table): void {
            $table->id();
            $table->string('farmer_code', 30)->unique();
            $table->string('full_name', 150)->index();
            $table->string('contact_number', 30)->nullable();
            $table->string('address_barangay', 255)->nullable();
            $table->date('registration_date');
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('farmers');
    }
};
