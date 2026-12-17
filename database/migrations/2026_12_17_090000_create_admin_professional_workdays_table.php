<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_professional_workdays', function (Blueprint $table) {
            $table->id();
            $table->string('unit_id', 32);
            $table->string('professional_key', 96);
            $table->char('period', 7);
            $table->json('weekdays');
            $table->timestamps();
            $table->unique(['unit_id', 'professional_key', 'period'], 'admin_workdays_scope_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_professional_workdays');
    }
};
