<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('member_code')->nullable()->unique()->after('id');
            $table->enum('role', ['student', 'librarian', 'admin'])->default('student')->after('password');
            $table->string('class_or_department')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('class_or_department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['member_code']);
            $table->dropColumn(['member_code', 'role', 'class_or_department', 'is_active']);
        });
    }
};
