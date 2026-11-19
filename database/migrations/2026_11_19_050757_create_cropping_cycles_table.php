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
        Schema::create('cropping_cycles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_plot_id')->constrained('farm_plots')->restrictOnDelete();
            $table->string('cycle_code', 30)->unique();
            $table->string('cycle_name', 150);
            $table->string('crop_type', 50)->nullable();
            $table->date('planting_date');
            $table->date('expected_harvest_date');
            $table->date('actual_harvest_date')->nullable();
            $table->string('status', 20)->default('planned')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['farm_plot_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cropping_cycles');
    }
};
