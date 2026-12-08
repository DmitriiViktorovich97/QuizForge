<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('topic');
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->json('questions');
            $table->json('answers')->nullable();
            $table->unsignedSmallInteger('current_index')->default(0);
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('status')->default('in_progress');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('adaptation_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->unsignedTinyInteger('correct_streak')->default(0);
            $table->unsignedTinyInteger('wrong_streak')->default(0);
            $table->json('topic_weights')->nullable();
            $table->json('change_log')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adaptation_profiles');
        Schema::dropIfExists('quiz_attempts');
    }
};
