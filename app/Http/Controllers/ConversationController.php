<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionMode;
use App\Enums\InstructorGender;
use App\Enums\InstructorPersonality;
use App\Enums\ResponseStyle;
use App\Enums\SpeechRateLevel;
use App\Enums\UserProfile;
use App\Models\AzureConfig;
use App\Models\Conversation;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ConversationController extends Controller
{
    /** Historial de conversaciones del usuario. */
    public function index()
    {
        $conversations = Auth::user()->conversations()->latest('started_at')->paginate(15);

        return view('conversations.index', ['conversations' => $conversations]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'topic_id' => ['nullable', 'exists:topics,id'],
            'custom_topic_name' => ['required_without:topic_id', 'nullable', 'string', 'max:255'],
            'instructor_gender' => ['required', 'in:'.implode(',', array_column(InstructorGender::cases(), 'value'))],
            'instructor_personality' => ['required', 'in:'.implode(',', array_column(InstructorPersonality::cases(), 'value'))],
            'speech_rate' => ['required', 'in:'.implode(',', array_column(SpeechRateLevel::cases(), 'value'))],
            'correction_mode' => ['required', 'in:'.implode(',', array_column(CorrectionMode::cases(), 'value'))],
            'profile' => ['required', 'in:'.implode(',', array_column(UserProfile::cases(), 'value'))],
            'response_style' => ['required', 'in:'.implode(',', array_column(ResponseStyle::cases(), 'value'))],
            'subtitles_on' => ['nullable', 'boolean'],
            'translation_on' => ['nullable', 'boolean'],
        ]);

        $topic = $data['topic_id'] ? Topic::find($data['topic_id']) : null;
        $profile = UserProfile::from($data['profile']);

        $conversation = Auth::user()->conversations()->create([
            'topic_id' => $topic?->id,
            'topic_category' => $topic->category ?? 'Personalizado',
            'topic_name' => $topic->name ?? $data['custom_topic_name'],
            'instructor_gender' => $data['instructor_gender'],
            'instructor_personality' => $data['instructor_personality'],
            'instructor_age' => 35,
            'speech_rate' => $data['speech_rate'],
            'correction_mode' => $data['correction_mode'],
            'profile' => $data['profile'],
            'response_style' => $data['response_style'],
            'subtitles_on' => $request->boolean('subtitles_on', true),
            'translation_on' => $profile->supportsTranslation() && $request->boolean('translation_on'),
            'started_at' => now(),
        ]);

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Conversation $conversation)
    {
        abort_unless($conversation->user_id === Auth::id(), 403);

        return view('conversations.show', [
            'conversation' => $conversation->load('messages'),
            'azureConfigured' => AzureConfig::current()->isOpenAiConfigured() && AzureConfig::current()->isSpeechConfigured(),
        ]);
    }
}
