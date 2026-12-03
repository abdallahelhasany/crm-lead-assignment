<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('company')->nullable();
            $table->string('region', 80)->nullable()->index();
            $table->string('source', 80)->nullable()->index();
            $table->string('product', 80)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('unassigned')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('first_contacted_at')->nullable();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('sla_breached_at')->nullable();
            $table->unsignedTinyInteger('escalation_level')->default(0);
            $table->string('unassigned_reason', 500)->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['assigned_to', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
