<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_goals', function (Blueprint $table) {
            $table->id();
            $table->string('unit_id', 32);
            $table->char('period', 7);
            $table->string('metric_key', 48);
            $table->decimal('target_value', 14, 2);
            $table->timestamps();
            $table->unique(['unit_id', 'period', 'metric_key'], 'admin_goals_scope_metric_unique');
            $table->index(['period', 'unit_id'], 'admin_goals_period_unit_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_goals');
    }
};
