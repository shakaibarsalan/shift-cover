<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unique(['team_id', 'name']);
        });

        Schema::create('skill_user', function (Blueprint $table) {
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['skill_id', 'user_id']);
        });

        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('skill_id')->nullable()->constrained()->nullOnDelete();
            // In UTC. What the clock on the wall says is worked out with the team's time zone.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['team_id', 'starts_at']);
            $table->index(['user_id', 'starts_at']);
        });

        Schema::create('cover_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asked_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 200)->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignId('covered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('settled_at')->nullable();
            $table->dateTime('manager_told_at')->nullable();
            $table->timestamps();
            // MySQL has no unique index with a condition. This column is empty for requests that are over, and
            // a unique index ignores empty values, so a shift has any number of old requests and one open one.
            $table->unsignedBigInteger('open_shift_id')->nullable()->virtualAs("if(status = 'open', shift_id, null)")->unique();
            $table->index(['status', 'manager_told_at']);
        });

        Schema::create('asks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cover_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('answer', 3)->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();
            $table->unique(['cover_request_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['asks', 'cover_requests', 'shifts', 'skill_user', 'skills'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
