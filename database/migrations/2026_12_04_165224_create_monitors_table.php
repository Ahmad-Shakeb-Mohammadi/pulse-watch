<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();

            $table->string('name', 100);
            $table->string('url', 2048);
            $table->string('method', 10)->default('GET');

            $table->unsignedInteger('check_interval_seconds')->default(300);
            $table->unsignedSmallInteger('timeout_seconds')->default(10);
            $table->unsignedSmallInteger('expected_status_code')->default(200);

            $table->boolean('is_active')->default(true);
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('last_checked_at')->nullable();

            $table->string('current_status', 20)->default('pending');
            $table->unsignedInteger('last_response_time_ms')->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->unsignedSmallInteger('consecutive_successes')->default(0);

            $table->timestamps();

            $table->index('organization_id');
            $table->index('site_id');
            $table->index(['is_active', 'next_check_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};