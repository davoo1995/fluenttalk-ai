<?php

namespace App\Services;

use App\Enums\CorrectionMode;
use App\Enums\InstructorGender;
use App\Enums\InstructorPersonality;
use App\Enums\ResponseStyle;
use App\Enums\UserProfile;
use App\Exceptions\AiServiceException;
use App\Exceptions\NotConfiguredException;
use App\Models\AzureConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Puerto directo de lib/services/azure_openai_service.dart (FluentTalk AI Flutter):
 * mismo endpoint (Azure AI Foundry "v1" base URL + /chat/completions, auth Bearer),
 * mismo contrato JSON de turno y misma construcción del system prompt por perfil/estilo.
 */
class AzureOpenAiService
{
    public function __construct(private readonly AzureConfig $config) {}

    /**
     * @param  array<int, array{role: 'user'|'instructor', text: string}>  $history
     * @return array{
     *     reply_text: string,
     *     correction: null|array{original: string, corrected: string, explanation: string},
     *     evaluation: null|array{grammar: int, pronunciation: int, fluency: int, vocabulary: int},
     *     reply_translation: ?string,
     *     user_message_translation: ?string,
     * }
     */
    public function sendTurn(
        array $history,
        string $topicCategory,
        string $topicName,
        InstructorGender $gender,
        InstructorPersonality $personality,
        int $approxAge,
        CorrectionMode $correctionMode,
        UserProfile $profile,
        ResponseStyle $responseStyle,
    ): array {
        if (! $this->config->isOpenAiConfigured()) {
            throw new NotConfiguredException('Las llaves de Azure OpenAI no están configuradas. Pide al administrador que las cargue en Configuración.');
        }

        $endpoint = rtrim((string) $this->config->openai_endpoint, '/');
        $messages = [
            ['role' => 'system', 'content' => $this->buildSystemPrompt(
                $topicCategory, $topicName, $gender, $personality, $approxAge,
                $correctionMode, $profile, $responseStyle,
            )],
            ...array_map(
                fn (array $m) => ['role' => $m['role'] === 'instructor' ? 'assistant' : 'user', 'content' => $m['text']],
                $history,
            ),
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$this->config->openai_api_key,
        ])->post("{$endpoint}/chat/completions", [
            'model' => $this->config->openai_deployment,
            'messages' => $messages,
            'response_format' => ['type' => 'json_object'],
            'max_tokens' => 800,
        ]);

        if ($response->failed()) {
            throw new AiServiceException('Azure OpenAI respondió con error: HTTP '.$response->status());
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content) || $content === '') {
            throw new AiServiceException('Azure OpenAI no devolvió contenido en la respuesta.');
        }

        $turn = json_decode($content, true);
        if (! is_array($turn)) {
            throw new AiServiceException('Azure OpenAI devolvió un JSON inválido: '.json_last_error_msg());
        }

        return $this->parseTurnResult($turn);
    }

    private function parseTurnResult(array $turn): array
    {
        $correction = null;
        if (is_array($turn['correction'] ?? null) && filled($turn['correction']['original'] ?? null)) {
            $correction = [
                'original' => (string) $turn['correction']['original'],
                'corrected' => (string) ($turn['correction']['corrected'] ?? ''),
                'explanation' => (string) ($turn['correction']['explanation'] ?? ''),
            ];
        }

        $evaluation = null;
        if (is_array($turn['evaluation'] ?? null)) {
            $evaluation = [
                'grammar' => (int) ($turn['evaluation']['grammar'] ?? 0),
                'pronunciation' => (int) ($turn['evaluation']['pronunciation'] ?? 0),
                'fluency' => (int) ($turn['evaluation']['fluency'] ?? 0),
                'vocabulary' => (int) ($turn['evaluation']['vocabulary'] ?? 0),
            ];
        }

        return [
            'reply_text' => (string) ($turn['reply'] ?? ''),
            'correction' => $correction,
            'evaluation' => $evaluation,
            'reply_translation' => isset($turn['reply_es']) ? (string) $turn['reply_es'] : null,
            'user_message_translation' => isset($turn['last_user_translation_es']) ? (string) $turn['last_user_translation_es'] : null,
        ];
    }

    private function buildSystemPrompt(
        string $topicCategory,
        string $topicName,
        InstructorGender $gender,
        InstructorPersonality $personality,
        int $approxAge,
        CorrectionMode $correctionMode,
        UserProfile $profile,
        ResponseStyle $responseStyle,
    ): string {
        $header = "You are an American English conversation instructor ({$personality->label()}, {$gender->value}, around {$approxAge} years old). "
            ."You are having a natural spoken conversation with a Spanish-speaking student about: {$topicName} ({$topicCategory}).";

        $bidirectionalIntro = 'Conversation style: '.strtoupper($profile === UserProfile::Advanced ? 'ADVANCED' : 'EXPERT').'. '
            .'This is a free, bidirectional conversation. The student may ask you questions at any point — about the topic, grammar, vocabulary, pronunciation, or anything else.';

        $tutorStyle = 'If the student asks something specific, answer it clearly and completely (like a tutor) before continuing. '
            .'If the student does not ask anything, keep the conversation flowing naturally; you do not need to end every reply with a question like in the basic style.';

        $nativeStyle = 'Respond the way a native speaker would in a real, casual conversation — keep it natural and conversational. '
            .'Do not give a long, lesson-style explanation unless the student explicitly asks for one (e.g. "can you explain that?"). '
            .'If the student does not ask anything, keep the conversation flowing naturally; you do not need to end every reply with a question like in the basic style.';

        $behavior = match ($profile) {
            UserProfile::Basic => 'Conversation style: BASIC. You lead the conversation — always end your reply with a question about the topic to keep the student talking. '
                .'The student only answers; do not expect or require them to ask you questions.',
            UserProfile::Advanced => "{$bidirectionalIntro} {$tutorStyle}",
            UserProfile::Expert => $responseStyle === ResponseStyle::Native
                ? "{$bidirectionalIntro} {$nativeStyle}"
                : "{$bidirectionalIntro} {$tutorStyle}",
        };

        $correctionBlock = "Correction mode: {$correctionMode->label()}. When correcting, {$correctionMode->promptRule()}";

        $translationFields = $profile->supportsTranslation()
            ? ",\n  \"reply_es\": \"Spanish translation of the 'reply' field\",\n  \"last_user_translation_es\": \"Spanish translation of the student's last message in the conversation history, or empty string if there is none\""
            : '';

        $jsonContract = <<<PROMPT
        Respond ONLY with a JSON object, no extra text, with exactly this shape:
        {
          "reply": "what the instructor says next, in English, continuing the conversation naturally",
          "correction": {
            "original": "exact phrase the student said that had an issue, or empty string if none",
            "corrected": "the correct version, or empty string if no correction applies",
            "explanation": "short explanation in Spanish of the grammar rule, or empty string"
          },
          "evaluation": {
            "grammar": "0-10",
            "pronunciation": "0-10",
            "fluency": "0-10",
            "vocabulary": "0-10"
          }{$translationFields}
        }
        If this is the first message of the conversation, start it yourself with a greeting and a question about the topic, and leave "correction" empty.
        PROMPT;

        return Str::squish($header)."\n\n".Str::squish($behavior)."\n\n".Str::squish($correctionBlock)."\n\n".$jsonContract;
    }
}
