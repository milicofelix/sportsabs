<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports_data_imports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_path', 2048);
            $table->string('source_hash', 64)->nullable();
            $table->string('status');
            $table->boolean('dry_run')->default(false);
            $table->unsignedInteger('teams_count')->default(0);
            $table->unsignedInteger('matches_count')->default(0);
            $table->text('error_message')->nullable();
            $table->json('errors')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['dry_run', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sports_data_imports');
    }
};
