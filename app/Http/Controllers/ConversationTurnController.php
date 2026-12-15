<?php

namespace App\Http\Controllers;

use App\Enums\MessageRole;
use App\Exceptions\AiServiceException;
use App\Exceptions\NotConfiguredException;
use App\Models\AzureConfig;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\AzureOpenAiService;
use App\Services\AzureSpeechService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConversationTurnController extends Controller
{
    /** Primer turno: la IA abre la conversación con un saludo, igual que _requestFirstInstructorTurn() en Flutter. */
    public function first(Conversation $conversation)
    {
        $this->authorizeConversation($conversation);

        if ($conversation->messages()->exists()) {
            return response()->json(['error' => 'Esta conversación ya empezó.'], 422);
        }

        try {
            $openAi = $this->openAiService();
            $result = $openAi->sendTurn(
                history: [],
                topicCategory: $conversation->topic_category,
                topicName: $conversation->topic_name,
                gender: $conversation->instructor_gender,
                personality: $conversation->instructor_personality,
                approxAge: $conversation->instructor_age,
                correctionMode: $conversation->correction_mode,
                profile: $conversation->profile,
                responseStyle: $conversation->response_style,
            );

            $instructorMessage = $this->createInstructorMessage($conversation, $result);

            return response()->json(['instructor_message' => $this->serializeMessage($instructorMessage)]);
        } catch (NotConfiguredException|AiServiceException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /** Turno del usuario: recibe el audio grabado (WAV 16kHz mono), transcribe, evalúa y pide el siguiente turno a la IA. */
    public function store(Request $request, Conversation $conversation)
    {
        $this->authorizeConversation($conversation);

        $request->validate(['audio' => ['required', 'file']]);
        $wavBytes = file_get_contents($request->file('audio')->getRealPath());

        try {
            $speech = $this->speechService();
            $transcription = $speech->transcribeWithPronunciation($wavBytes);

            if ($transcription['transcript'] === '') {
                return response()->json(['error' => 'No se entendió el audio, intenta de nuevo.'], 422);
            }

            $userMessage = $conversation->messages()->create([
                'role' => MessageRole::User,
                'text' => $transcription['transcript'],
                'pronunciation_words' => $transcription['words'],
            ]);

            $history = $conversation->messages()
                ->orderBy('id')
                ->get(['role', 'text'])
                ->map(fn (ConversationMessage $m) => ['role' => $m->role->value, 'text' => $m->text])
                ->all();

            $openAi = $this->openAiService();
            $result = $openAi->sendTurn(
                history: $history,
                topicCategory: $conversation->topic_category,
                topicName: $conversation->topic_name,
                gender: $conversation->instructor_gender,
                personality: $conversation->instructor_personality,
                approxAge: $conversation->instructor_age,
                correctionMode: $conversation->correction_mode,
                profile: $conversation->profile,
                responseStyle: $conversation->response_style,
            );

            if ($result['correction'] || $result['user_message_translation']) {
                $userMessage->update([
                    'correction_original' => $result['correction']['original'] ?? null,
                    'correction_corrected' => $result['correction']['corrected'] ?? null,
                    'correction_explanation' => $result['correction']['explanation'] ?? null,
                    'eval_grammar' => $result['evaluation']['grammar'] ?? null,
                    'eval_pronunciation' => $result['evaluation']['pronunciation'] ?? null,
                    'eval_fluency' => $result['evaluation']['fluency'] ?? null,
                    'eval_vocabulary' => $result['evaluation']['vocabulary'] ?? null,
                    'translation' => $result['user_message_translation'],
                ]);
            }

            $instructorMessage = $this->createInstructorMessage($conversation, $result);

            return response()->json([
                'user_message' => $this->serializeMessage($userMessage->fresh()),
                'instructor_message' => $this->serializeMessage($instructorMessage),
            ]);
        } catch (NotConfiguredException|AiServiceException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    private function createInstructorMessage(Conversation $conversation, array $result): ConversationMessage
    {
        $message = $conversation->messages()->create([
            'role' => MessageRole::Instructor,
            'text' => $result['reply_text'],
            'translation' => $result['reply_translation'],
        ]);

        try {
            $mp3 = $this->speechService()->synthesizeSpeech($result['reply_text'], $conversation->speech_rate, $conversation->instructor_gender);
            $path = 'tts/'.$message->id.'-'.Str::random(8).'.mp3';
            Storage::disk('public')->put($path, $mp3);
            $message->update(['audio_path' => $path]);
        } catch (NotConfiguredException|AiServiceException) {
            // El texto ya se guardó; si falla el audio, la conversación sigue por subtítulos.
        }

        return $message->fresh();
    }

    private function serializeMessage(ConversationMessage $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role->value,
            'text' => $message->text,
            'translation' => $message->translation,
            'audio_url' => $message->audioUrl(),
            'pronunciation_words' => $message->pronunciation_words,
            'correction' => $message->hasCorrection() ? [
                'original' => $message->correction_original,
                'corrected' => $message->correction_corrected,
                'explanation' => $message->correction_explanation,
                'had_error' => $message->correctionHadError(),
            ] : null,
            'evaluation' => $message->hasEvaluation() ? [
                'grammar' => $message->eval_grammar,
                'pronunciation' => $message->eval_pronunciation,
                'fluency' => $message->eval_fluency,
                'vocabulary' => $message->eval_vocabulary,
            ] : null,
        ];
    }

    private function authorizeConversation(Conversation $conversation): void
    {
        abort_unless($conversation->user_id === Auth::id(), 403);
    }

    private function openAiService(): AzureOpenAiService
    {
        return new AzureOpenAiService(AzureConfig::current());
    }

    private function speechService(): AzureSpeechService
    {
        return new AzureSpeechService(AzureConfig::current());
    }
}
