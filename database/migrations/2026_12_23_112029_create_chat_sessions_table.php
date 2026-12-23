<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('ai_persona_id')
                ->nullable()
                ->constrained('ai_personas')
                ->nullOnDelete();

            $table->string('title')->default('New Chat');
            $table->string('model');

            $table->longText('system_prompt')->nullable();
            $table->float('temperature')->nullable();
            $table->float('top_p')->nullable();
            $table->integer('num_ctx')->nullable();
            $table->integer('max_tokens')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};