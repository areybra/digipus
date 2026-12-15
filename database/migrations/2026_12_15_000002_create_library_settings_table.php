<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('max_active_loans')->default(2);
            $table->unsignedInteger('loan_duration_days')->default(7);
            $table->unsignedInteger('renewal_duration_days')->default(3);
            $table->unsignedInteger('max_renewals')->default(1);
            $table->decimal('fine_per_day', 10, 2)->default(1000.00);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_settings');
    }
};
