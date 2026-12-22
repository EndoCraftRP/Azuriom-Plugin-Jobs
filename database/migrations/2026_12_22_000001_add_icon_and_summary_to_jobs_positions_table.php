<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs_apply_positions', function (Blueprint $table) {
            $table->string('icon', 50)->nullable()->after('description');
            $table->string('summary')->nullable()->after('icon');
        });
    }

    public function down(): void
    {
        Schema::table('jobs_apply_positions', function (Blueprint $table) {
            $table->dropColumn(['icon', 'summary']);
        });
    }
};
