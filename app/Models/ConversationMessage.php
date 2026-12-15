<?php

namespace App\Models;

use App\Enums\MessageRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'conversation_id', 'role', 'text', 'translation',
    'correction_original', 'correction_corrected', 'correction_explanation',
    'eval_grammar', 'eval_pronunciation', 'eval_fluency', 'eval_vocabulary',
    'pronunciation_words', 'audio_path',
])]
class ConversationMessage extends Model
{
    protected function casts(): array
    {
        return [
            'role' => MessageRole::class,
            'pronunciation_words' => 'array',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function hasCorrection(): bool
    {
        return filled($this->correction_original) || filled($this->correction_corrected);
    }

    public function correctionHadError(): bool
    {
        return trim((string) $this->correction_original) !== trim((string) $this->correction_corrected);
    }

    public function hasEvaluation(): bool
    {
        return ! is_null($this->eval_grammar);
    }

    public function audioUrl(): ?string
    {
        return $this->audio_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->audio_path) : null;
    }
}
