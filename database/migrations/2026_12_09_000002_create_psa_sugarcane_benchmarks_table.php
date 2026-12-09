<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('psa_sugarcane_benchmarks', function (Blueprint $table): void {
            $table->id();
            $table->string('dataset_code', 32)->index(); // e.g., PSA-REG06
            $table->string('region', 120);
            $table->string('crop_name', 120);
            $table->string('period', 16); // e.g., 2015-Q1
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('quarter');
            $table->decimal('volume_mt', 14, 2);
            $table->string('source_citation', 255);
            $table->timestamps();

            $table->unique(['dataset_code', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('psa_sugarcane_benchmarks');
    }
};

