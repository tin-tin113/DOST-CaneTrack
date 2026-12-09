<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forecast_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_metric', 32); // harvest_mt | expenses_php
            $table->string('data_source', 32)->default('database'); // database | csv_upload
            $table->string('source_label', 150);
            $table->string('frequency', 20)->default('monthly'); // monthly | quarterly
            $table->unsignedSmallInteger('horizon')->default(6);
            $table->string('model_used', 120);
            $table->boolean('is_fallback')->default(false);
            $table->text('model_notice')->nullable();
            $table->unsignedInteger('historical_count')->default(0);
            $table->json('historical_series');
            $table->json('forecast_series');
            $table->json('metrics')->nullable();
            $table->string('ai_provider', 32)->default('offline_fallback'); // gemini | offline_fallback
            $table->text('ai_summary')->nullable();
            $table->json('ai_recommendations')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['target_metric', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forecast_runs');
    }
};

