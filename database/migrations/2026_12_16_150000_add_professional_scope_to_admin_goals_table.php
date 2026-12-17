<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin_goals', function (Blueprint $table) {
            $table->string('professional_key', 96)->default('todos')->after('unit_id');
            $table->dropUnique('admin_goals_scope_metric_unique');
            $table->unique(['unit_id', 'professional_key', 'period', 'metric_key'], 'admin_goals_professional_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::table('admin_goals', function (Blueprint $table) {
            $table->dropUnique('admin_goals_professional_scope_unique');
            $table->dropColumn('professional_key');
            $table->unique(['unit_id', 'period', 'metric_key'], 'admin_goals_scope_metric_unique');
        });
    }
};
