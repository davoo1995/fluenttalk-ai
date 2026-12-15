<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->text('text');
            $table->text('translation')->nullable();

            $table->text('correction_original')->nullable();
            $table->text('correction_corrected')->nullable();
            $table->text('correction_explanation')->nullable();

            $table->unsignedTinyInteger('eval_grammar')->nullable();
            $table->unsignedTinyInteger('eval_pronunciation')->nullable();
            $table->unsignedTinyInteger('eval_fluency')->nullable();
            $table->unsignedTinyInteger('eval_vocabulary')->nullable();

            $table->json('pronunciation_words')->nullable();
            $table->string('audio_path')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
    }
};
