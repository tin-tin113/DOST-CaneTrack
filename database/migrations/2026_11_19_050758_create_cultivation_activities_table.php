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
        Schema::create('cultivation_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('farm_plot_id')->constrained('farm_plots')->restrictOnDelete();
            $table->foreignId('cropping_cycle_id')->constrained('cropping_cycles')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('activity_type', 50)->index();
            $table->date('activity_date')->index();
            $table->text('description');
            $table->string('responsible_person', 150);
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['cropping_cycle_id', 'activity_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cultivation_activities');
    }
};
