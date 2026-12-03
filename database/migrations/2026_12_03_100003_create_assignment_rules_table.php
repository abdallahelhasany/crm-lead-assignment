<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('priority')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->string('field', 20);
            $table->string('operator', 20)->default('equals');
            $table->string('value', 255)->nullable();
            $table->string('strategy', 20);
            $table->foreignId('fixed_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('rule_user', function (Blueprint $table) {
            $table->foreignId('assignment_rule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['assignment_rule_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rule_user');
        Schema::dropIfExists('assignment_rules');
    }
};
