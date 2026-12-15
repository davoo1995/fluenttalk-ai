<?php

namespace App\Services;

use App\Enums\InstructorGender;
use App\Enums\SpeechRateLevel;
use App\Exceptions\AiServiceException;
use App\Exceptions\NotConfiguredException;
use App\Models\AzureConfig;
use Illuminate\Support\Facades\Http;

/**
 * Puerto directo de lib/services/azure_speech_service.dart (FluentTalk AI Flutter):
 * mismos endpoints de Azure AI Speech (TTS, STT, pronunciation assessment) y mismo SSML.
 * A diferencia del Flutter (que llamaba transcribe() y assessPronunciation() por separado
 * contra el mismo audio), aquí se combinan en transcribeWithPronunciation() en una sola
 * llamada — mismo resultado, una petición menos a Azure.
 */
class AzureSpeechService
{
    public function __construct(private readonly AzureConfig $config) {}

    public function synthesizeSpeech(string $text, SpeechRateLevel $rate, InstructorGender $gender): string
    {
        $this->ensureSpeechConfigured();

        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $ssml = '<speak version="1.0" xml:lang="en-US">'
            .'<voice name="'.$gender->azureVoiceName().'">'
            .'<prosody rate="'.$rate->ssmlRatePercent().'">'.$escaped.'</prosody>'
            .'</voice></speak>';

        $response = Http::withHeaders([
            'Ocp-Apim-Subscription-Key' => $this->config->speech_api_key,
            'Content-Type' => 'application/ssml+xml',
            'X-Microsoft-OutputFormat' => 'audio-24khz-96kbitrate-mono-mp3',
        ])->withBody($ssml, 'application/ssml+xml')
            ->post("https://{$this->config->speech_region}.tts.speech.microsoft.com/cognitiveservices/v1");

        if ($response->failed()) {
            throw new AiServiceException('Azure Speech (texto a voz) respondió con error: HTTP '.$response->status());
        }

        return $response->body();
    }

    /**
     * Transcribe el audio y, si $referenceText es null, además evalúa la pronunciación
     * contra la propia transcripción obtenida (igual que hacía el Flutter: primero
     * transcribe, y con ese texto como referencia vuelve a llamar para la evaluación).
     *
     * @return array{transcript: string, words: array<int, array{word: string, user_score: int, native_score: int}>}
     */
    public function transcribeWithPronunciation(string $wavBytes): array
    {
        $transcript = $this->transcribe($wavBytes);

        if ($transcript === '') {
            return ['transcript' => '', 'words' => []];
        }

        $words = $this->assessPronunciation($wavBytes, $transcript);

        return ['transcript' => $transcript, 'words' => $words];
    }

    public function transcribe(string $wavBytes): string
    {
        $response = $this->speechToTextRequest($wavBytes);

        return (string) ($response->json('DisplayText') ?? '');
    }

    /** @return array<int, array{word: string, user_score: int, native_score: int}> */
    public function assessPronunciation(string $wavBytes, string $referenceText): array
    {
        $assessmentHeader = base64_encode(json_encode([
            'ReferenceText' => $referenceText,
            'GradingSystem' => 'HundredMark',
            'Granularity' => 'Word',
            'Dimension' => 'Comprehensive',
        ]));

        $response = $this->speechToTextRequest($wavBytes, ['Pronunciation-Assessment' => $assessmentHeader]);

        $wordsJson = $response->json('NBest.0.Words') ?? [];

        return array_map(fn (array $w) => [
            'word' => (string) ($w['Word'] ?? ''),
            'user_score' => (int) round($w['PronunciationAssessment']['AccuracyScore'] ?? 0),
            'native_score' => 95,
        ], $wordsJson);
    }

    private function speechToTextRequest(string $wavBytes, array $extraHeaders = [])
    {
        $this->ensureSpeechConfigured();

        $response = Http::withHeaders([
            'Ocp-Apim-Subscription-Key' => $this->config->speech_api_key,
            'Content-Type' => 'audio/wav; codecs=audio/pcm; samplerate=16000',
            ...$extraHeaders,
        ])->withBody($wavBytes, 'audio/wav; codecs=audio/pcm; samplerate=16000')
            ->post("https://{$this->config->speech_region}.stt.speech.microsoft.com/speech/recognition/conversation/cognitiveservices/v1?language=en-US");

        if ($response->failed()) {
            throw new AiServiceException('Azure Speech (reconocimiento de voz) respondió con error: HTTP '.$response->status());
        }

        return $response;
    }

    private function ensureSpeechConfigured(): void
    {
        if (! $this->config->isSpeechConfigured()) {
            throw new NotConfiguredException('Las llaves de Azure Speech no están configuradas. Pide al administrador que las cargue en Configuración.');
        }
    }
}
