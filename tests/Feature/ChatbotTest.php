<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    public function test_it_answers_from_the_local_knowledge_base_without_a_provider_key(): void
    {
        config([
            'services.assuredrent_ai.provider' => 'openrouter',
            'services.assuredrent_ai.openrouter.key' => null,
        ]);

        $response = $this->postJson('/api/chatbot/message', [
            'message' => 'How do I complete a background check?',
            'role' => 'landlord',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('mode', 'knowledge')
            ->assertJsonPath('sources.0', 'Complete a background check');

        $this->assertStringContainsString('Applications', $response->json('answer'));
    }

    public function test_it_uses_openrouter_when_configured(): void
    {
        config([
            'services.assuredrent_ai.provider' => 'openrouter',
            'services.assuredrent_ai.openrouter.key' => 'test-key',
            'services.assuredrent_ai.openrouter.url' => 'https://openrouter.ai/api/v1/chat/completions',
            'services.assuredrent_ai.openrouter.model' => 'openrouter/free',
        ]);

        Http::fake([
            'openrouter.ai/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => "1. Click `Applications`.\n2. Open the applicant.\n3. Click the background-check shield.",
                    ],
                ]],
            ]),
        ]);

        $response = $this->postJson('/api/chatbot/message', [
            'message' => 'How do I complete a background check?',
            'role' => 'landlord',
            'history' => [
                ['role' => 'user', 'content' => 'I am reviewing an applicant.'],
                ['role' => 'assistant', 'content' => 'What would you like to do?'],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('mode', 'openrouter')
            ->assertJsonPath('success', true);

        Http::assertSent(function (Request $request): bool {
            $messages = $request->data()['messages'] ?? [];

            return $request->hasHeader('Authorization', 'Bearer test-key')
                && ($request->data()['model'] ?? null) === 'openrouter/free'
                && str_contains((string) ($messages[0]['content'] ?? ''), 'Complete a background check')
                && ($messages[array_key_last($messages)]['content'] ?? null) === 'How do I complete a background check?';
        });
    }

    public function test_it_rejects_oversized_messages(): void
    {
        $response = $this->postJson('/api/chatbot/message', [
            'message' => str_repeat('a', 801),
            'role' => 'guest',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_the_homepage_renders_the_chat_drawer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Ask AssuredRent')
            ->assertSee('What would you like to do?');
    }
}
