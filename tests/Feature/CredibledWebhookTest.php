<?php

namespace Tests\Feature;

use App\Models\CredibledWebhookEvent;
use App\Support\Credibled\WebhookSignature;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

// add/update by tanmay das 11-12-26: Credibled webhook endpoint -- runs only its own migration on the in-memory db
class CredibledWebhookTest extends TestCase
{
    private const PAYLOAD = [
        'uuid' => 'test-check-uuid-1',
        'email' => 'tenant@example.com',
        'scan_type' => 'Criminal Record Check',
        'data_type' => 'background_check',
        'application_status' => 'In Progress',
        'scan_list' => [['status' => 'In Progress', 'result' => null]],
        'created_at' => '2026-12-11T10:00:00Z',
        'updated_at' => '2026-12-11T10:05:00Z',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        // global web middleware that reads the settings table, which this isolated db does not have
        $this->withoutMiddleware([\App\Http\Middleware\CheckMaintenanceMode::class, \App\Http\Middleware\RunBackgroundTasks::class]);
        Artisan::call('migrate', [
            '--path' => 'database/migrations/2026_12_11_000000_create_credibled_webhook_events_table.php',
        ]);
    }

    public function test_without_secret_it_stores_the_event_as_unverified(): void
    {
        config(['services.credibled.webhook_secret' => '']);

        $this->postJson('/webhooks/credibled', self::PAYLOAD)->assertOk()->assertJson(['received' => true]);

        $event = CredibledWebhookEvent::sole();
        $this->assertSame('test-check-uuid-1', $event->check_uuid);
        $this->assertSame('background_check', $event->data_type);
        $this->assertSame('In Progress', $event->application_status);
        $this->assertNull($event->signature_valid);
        $this->assertNull($event->processed_at);
        $this->assertSame(self::PAYLOAD, $event->payloadData());
    }

    public function test_with_secret_a_valid_canonical_signature_is_accepted(): void
    {
        config(['services.credibled.webhook_secret' => 'unit-test-secret']);
        $raw = json_encode(self::PAYLOAD);
        $signature = WebhookSignature::sign(WebhookSignature::canonicalFromRaw($raw), 'unit-test-secret');

        $this->call('POST', '/webhooks/credibled', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HMAC_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $event = CredibledWebhookEvent::sole();
        $this->assertTrue($event->signature_valid);
        $this->assertSame(WebhookSignature::MODE_CANONICAL, $event->signature_mode);
    }

    public function test_with_secret_a_missing_or_bad_signature_is_rejected_and_recorded(): void
    {
        config(['services.credibled.webhook_secret' => 'unit-test-secret']);

        $this->postJson('/webhooks/credibled', self::PAYLOAD)->assertStatus(401);
        $this->postJson('/webhooks/credibled', self::PAYLOAD, ['X-HMAC-Signature' => str_repeat('f', 64)])->assertStatus(401);

        $this->assertSame(2, CredibledWebhookEvent::where('signature_valid', false)->count());
    }
}
