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
        Schema::create('agricultural_inputs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_plot_id')->constrained('farm_plots')->restrictOnDelete();
            $table->foreignId('cropping_cycle_id')->constrained('cropping_cycles')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('input_name', 150);
            $table->string('input_category', 50)->index();
            $table->decimal('quantity', 12, 3)->unsigned();
            $table->string('unit', 30);
            $table->decimal('unit_cost', 12, 2)->unsigned();
            $table->decimal('total_cost', 14, 2)->unsigned();
            $table->date('date_used')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['cropping_cycle_id', 'date_used']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agricultural_inputs');
    }
};
