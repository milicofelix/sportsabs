<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('competition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('home_team_id')->constrained('teams')->cascadeOnDelete();
            $table->foreignId('away_team_id')->constrained('teams')->cascadeOnDelete();
            $table->string('slug');
            $table->string('stage')->default('group');
            $table->string('group_name')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->string('venue')->nullable();
            $table->string('status')->default('scheduled');
            $table->unsignedTinyInteger('home_score')->nullable();
            $table->unsignedTinyInteger('away_score')->nullable();
            $table->unsignedTinyInteger('home_possession')->nullable();
            $table->unsignedTinyInteger('away_possession')->nullable();
            $table->unsignedTinyInteger('home_shots')->nullable();
            $table->unsignedTinyInteger('away_shots')->nullable();
            $table->json('lineups')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['competition_id', 'slug']);
            $table->index(['competition_id', 'status']);
            $table->index(['competition_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
