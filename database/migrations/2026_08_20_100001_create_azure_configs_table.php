<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Config de Azure única, compartida por todos los usuarios y editable solo por el admin.
     * Las llaves se guardan cifradas (cast 'encrypted' en el modelo AzureConfig).
     */
    public function up(): void
    {
        Schema::create('azure_configs', function (Blueprint $table) {
            $table->id();
            $table->text('openai_endpoint')->nullable();
            $table->text('openai_api_key')->nullable();
            $table->text('openai_deployment')->nullable();
            $table->text('speech_region')->nullable();
            $table->text('speech_api_key')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('azure_configs');
    }
};
