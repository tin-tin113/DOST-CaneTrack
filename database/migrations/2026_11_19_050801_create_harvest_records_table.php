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
        Schema::create('harvest_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_plot_id')->constrained('farm_plots')->restrictOnDelete();
            $table->foreignId('cropping_cycle_id')->constrained('cropping_cycles')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('harvest_date')->index();
            $table->decimal('quantity', 12, 3)->unsigned();
            $table->string('unit', 20)->default('kg');
            $table->decimal('quantity_kg', 14, 3)->unsigned();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['cropping_cycle_id', 'harvest_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('harvest_records');
    }
};
