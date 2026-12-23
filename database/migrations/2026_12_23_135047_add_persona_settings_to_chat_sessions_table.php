<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('chat_sessions', 'ai_persona_id')) {
                $table->foreignId('ai_persona_id')
                    ->nullable()
                    ->constrained('ai_personas')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('chat_sessions', 'system_prompt')) {
                $table->longText('system_prompt')->nullable();
            }

            if (!Schema::hasColumn('chat_sessions', 'temperature')) {
                $table->float('temperature')->nullable();
            }

            if (!Schema::hasColumn('chat_sessions', 'top_p')) {
                $table->float('top_p')->nullable();
            }

            if (!Schema::hasColumn('chat_sessions', 'num_ctx')) {
                $table->integer('num_ctx')->nullable();
            }

            if (!Schema::hasColumn('chat_sessions', 'max_tokens')) {
                $table->integer('max_tokens')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('chat_sessions', function (Blueprint $table) {
            // Tidak menghapus kolom agar data tetap aman.
        });
    }
};
