<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_run_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('forecast_run_id')->constrained('forecast_runs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('question');
            $table->text('answer');
            $table->string('provider', 40)->default('offline_fallback');
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['forecast_run_id', 'user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_run_messages');
    }
};

