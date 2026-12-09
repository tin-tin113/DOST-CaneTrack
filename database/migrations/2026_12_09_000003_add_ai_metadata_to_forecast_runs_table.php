<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forecast_runs', function (Blueprint $table): void {
            $table->string('ai_model', 64)->nullable()->after('ai_provider');
            $table->unsignedInteger('ai_latency_ms')->nullable()->after('ai_model');
            $table->timestamp('ai_generated_at')->nullable()->after('ai_latency_ms');
        });
    }

    public function down(): void
    {
        Schema::table('forecast_runs', function (Blueprint $table): void {
            $table->dropColumn(['ai_model', 'ai_latency_ms', 'ai_generated_at']);
        });
    }
};

