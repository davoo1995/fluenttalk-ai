<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->string('topic_category');
            $table->string('topic_name');
            $table->string('instructor_gender');
            $table->string('instructor_personality');
            $table->unsignedTinyInteger('instructor_age')->default(35);
            $table->string('speech_rate');
            $table->string('correction_mode');
            $table->string('profile');
            $table->string('response_style');
            $table->boolean('subtitles_on')->default(true);
            $table->boolean('translation_on')->default(false);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
