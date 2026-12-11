<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('url', 2048);
            $table->string('type', 20)->default('website');
            $table->string('category', 50)->nullable();
            $table->text('description')->nullable();

            $table->string('logo_url', 2048)->nullable();
            $table->string('logo_public_id', 255)->nullable();

            $table->boolean('is_public')->default(false);
            $table->string('verification_token', 64)->nullable()->unique();
            $table->timestamp('verified_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('organization_id');
            $table->index(['is_public', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};