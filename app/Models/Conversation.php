<?php

namespace App\Models;

use App\Enums\CorrectionMode;
use App\Enums\InstructorGender;
use App\Enums\InstructorPersonality;
use App\Enums\ResponseStyle;
use App\Enums\SpeechRateLevel;
use App\Enums\UserProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'topic_id', 'topic_category', 'topic_name',
    'instructor_gender', 'instructor_personality', 'instructor_age',
    'speech_rate', 'correction_mode', 'profile', 'response_style',
    'subtitles_on', 'translation_on', 'started_at', 'ended_at',
])]
class Conversation extends Model
{
    protected function casts(): array
    {
        return [
            'instructor_gender' => InstructorGender::class,
            'instructor_personality' => InstructorPersonality::class,
            'speech_rate' => SpeechRateLevel::class,
            'correction_mode' => CorrectionMode::class,
            'profile' => UserProfile::class,
            'response_style' => ResponseStyle::class,
            'subtitles_on' => 'boolean',
            'translation_on' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->orderBy('id');
    }
}
