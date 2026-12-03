<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 32)->nullable();
            $table->string('role', 20)->default('rep')->index();
            $table->string('availability', 20)->default('available');
            $table->unsignedInteger('daily_cap')->nullable();
            $table->unsignedInteger('monthly_cap')->nullable();
            $table->timestamp('last_assigned_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role', 'availability', 'daily_cap', 'monthly_cap', 'last_assigned_at']);
        });
    }
};
