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
        Schema::table('cultivation_activities', function (Blueprint $table): void {
            $table->string('other_activity_name', 150)->nullable()->after('activity_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cultivation_activities', function (Blueprint $table): void {
            $table->dropColumn('other_activity_name');
        });
    }
};
