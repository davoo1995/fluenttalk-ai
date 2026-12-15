<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['openai_endpoint', 'openai_api_key', 'openai_deployment', 'speech_region', 'speech_api_key'])]
class AzureConfig extends Model
{
    protected function casts(): array
    {
        return [
            'openai_endpoint' => 'encrypted',
            'openai_api_key' => 'encrypted',
            'openai_deployment' => 'encrypted',
            'speech_region' => 'encrypted',
            'speech_api_key' => 'encrypted',
        ];
    }

    /** Siempre hay una sola fila de configuración compartida. */
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }

    public function isOpenAiConfigured(): bool
    {
        return filled($this->openai_endpoint) && filled($this->openai_api_key) && filled($this->openai_deployment);
    }

    public function isSpeechConfigured(): bool
    {
        return filled($this->speech_region) && filled($this->speech_api_key);
    }
}
