<?php

namespace Tests\Unit;

use App\Enums\CorrectionMode;
use App\Enums\InstructorGender;
use App\Enums\InstructorPersonality;
use App\Enums\ResponseStyle;
use App\Enums\UserProfile;
use App\Models\AzureConfig;
use App\Services\AzureOpenAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AzureOpenAiServiceTest extends TestCase
{
    use RefreshDatabase;

    private function configuredService(): AzureOpenAiService
    {
        $config = AzureConfig::create([
            'openai_endpoint' => 'https://example.services.ai.azure.com/openai/v1',
            'openai_api_key' => 'secret-key',
            'openai_deployment' => 'gpt-4.1-mini',
        ]);

        return new AzureOpenAiService($config);
    }

    public function test_basic_profile_prompts_the_instructor_to_lead_with_a_question(): void
    {
        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['reply' => 'Hi!'])]]],
        ])]);

        $this->configuredService()->sendTurn(
            history: [],
            topicCategory: 'Negocios', topicName: 'Reuniones',
            gender: InstructorGender::Female, personality: InstructorPersonality::FriendlyTeacher, approxAge: 35,
            correctionMode: CorrectionMode::Balanced, profile: UserProfile::Basic, responseStyle: ResponseStyle::Tutor,
        );

        Http::assertSent(function ($request) {
            $system = $request->data()['messages'][0]['content'];

            return str_contains($system, 'BASIC')
                && str_contains($system, 'always end your reply with a question');
        });
    }

    public function test_expert_profile_requests_spanish_translation_fields(): void
    {
        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['reply' => 'Hi!'])]]],
        ])]);

        $this->configuredService()->sendTurn(
            history: [],
            topicCategory: 'Negocios', topicName: 'Reuniones',
            gender: InstructorGender::Male, personality: InstructorPersonality::Coworker, approxAge: 40,
            correctionMode: CorrectionMode::Strict, profile: UserProfile::Expert, responseStyle: ResponseStyle::Native,
        );

        Http::assertSent(fn ($request) => str_contains($request->data()['messages'][0]['content'], 'reply_es'));
    }

    public function test_advanced_profile_does_not_request_translation_fields(): void
    {
        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode(['reply' => 'Hi!'])]]],
        ])]);

        $this->configuredService()->sendTurn(
            history: [],
            topicCategory: 'Viajes', topicName: 'Hotel',
            gender: InstructorGender::Female, personality: InstructorPersonality::Interviewer, approxAge: 30,
            correctionMode: CorrectionMode::Natural, profile: UserProfile::Advanced, responseStyle: ResponseStyle::Tutor,
        );

        Http::assertSent(fn ($request) => ! str_contains($request->data()['messages'][0]['content'], 'reply_es'));
    }

    public function test_parses_correction_and_evaluation_from_the_ai_response(): void
    {
        Http::fake(['*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'reply' => 'Great job!',
                'correction' => ['original' => 'I go yesterday', 'corrected' => 'I went yesterday', 'explanation' => 'Pasado simple.'],
                'evaluation' => ['grammar' => 7, 'pronunciation' => 8, 'fluency' => 6, 'vocabulary' => 9],
            ])]]],
        ])]);

        $result = $this->configuredService()->sendTurn(
            history: [['role' => 'user', 'text' => 'I go yesterday']],
            topicCategory: 'Negocios', topicName: 'Ventas',
            gender: InstructorGender::Female, personality: InstructorPersonality::BusinessClient, approxAge: 45,
            correctionMode: CorrectionMode::Strict, profile: UserProfile::Basic, responseStyle: ResponseStyle::Tutor,
        );

        $this->assertSame('Great job!', $result['reply_text']);
        $this->assertSame('I went yesterday', $result['correction']['corrected']);
        $this->assertSame(7, $result['evaluation']['grammar']);
    }

    public function test_throws_not_configured_exception_when_azure_keys_are_missing(): void
    {
        $this->expectException(\App\Exceptions\NotConfiguredException::class);

        $config = AzureConfig::create([]);
        (new AzureOpenAiService($config))->sendTurn(
            history: [],
            topicCategory: 'Negocios', topicName: 'Reuniones',
            gender: InstructorGender::Female, personality: InstructorPersonality::FriendlyTeacher, approxAge: 35,
            correctionMode: CorrectionMode::Balanced, profile: UserProfile::Basic, responseStyle: ResponseStyle::Tutor,
        );
    }
}
