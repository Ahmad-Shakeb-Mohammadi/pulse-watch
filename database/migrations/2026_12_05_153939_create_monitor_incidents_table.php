<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();

            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->string('cause', 255)->nullable();
            $table->unsignedInteger('failed_checks')->default(0);

            $table->timestamps();

            $table->index(['monitor_id', 'started_at']);
            $table->index(['organization_id', 'resolved_at']);
        });

        DB::statement('
            CREATE UNIQUE INDEX monitor_incidents_one_open_per_monitor
            ON monitor_incidents (monitor_id)
            WHERE resolved_at IS NULL
        ');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS monitor_incidents_one_open_per_monitor');
        Schema::dropIfExists('monitor_incidents');
    }
};