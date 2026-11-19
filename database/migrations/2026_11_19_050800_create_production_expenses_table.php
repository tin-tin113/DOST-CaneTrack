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
        Schema::create('production_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_plot_id')->constrained('farm_plots')->restrictOnDelete();
            $table->foreignId('cropping_cycle_id')->constrained('cropping_cycles')->restrictOnDelete();
            $table->foreignId('agricultural_input_id')->nullable()->constrained('agricultural_inputs')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 50)->index();
            $table->string('description', 255);
            $table->decimal('amount', 12, 2)->unsigned();
            $table->date('expense_date')->index();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['cropping_cycle_id', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_expenses');
    }
};
