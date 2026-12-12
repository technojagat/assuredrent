<?php

namespace Tests\Feature;

use App\Mail\CriminalRecordCheckAdminMail;
use App\Mail\CriminalRecordCheckInvoiceMail;
use App\Models\CredibledWebhookEvent;
use App\Models\CriminalRecordCheck;
use App\Services\Credibled\CredibledClient;
use App\Services\CriminalRecordCheckService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// add/update by tanmay das 11-12-26: Credibled webhook -> criminal_record_checks, and the one-time fulfilment claim.
// Runs only the two Credibled migrations on the in-memory db (the rest of the schema is not needed here).
class CriminalRecordCheckWebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([\App\Http\Middleware\CheckMaintenanceMode::class, \App\Http\Middleware\RunBackgroundTasks::class]);
        foreach ([
            'database/migrations/2026_12_11_000000_create_credibled_webhook_events_table.php',
            'database/migrations/2026_12_11_000100_create_criminal_record_checks_table.php',
        ] as $path) {
            Artisan::call('migrate', ['--path' => $path]);
        }
        config(['services.credibled.webhook_secret' => '']);

        // just enough of settings / tax rates / users / properties / tenant_applications for the fulfilment path
        \Illuminate\Support\Facades\Schema::create('settings', function ($t) {
            $t->id(); $t->string('key')->unique(); $t->text('value')->nullable(); $t->boolean('is_secret')->default(false); $t->timestamps();
        });
        \Illuminate\Support\Facades\Schema::create('canada_tax_rates', function ($t) {
            $t->id(); $t->string('code'); $t->string('province_territory')->nullable();
            foreach (['hst', 'gst', 'qst', 'pst', 'rst'] as $c) { $t->decimal($c, 8, 5)->nullable(); }
            $t->timestamps();
        });
        \Illuminate\Support\Facades\Schema::create('users', function ($t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->string('tenant_id')->nullable(); $t->string('landlord_id')->nullable(); $t->string('avatar')->nullable(); $t->softDeletes();
            $t->timestamps();
        });
        \Illuminate\Support\Facades\Schema::create('properties', function ($t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('property_title')->nullable();
            $t->string('property_identifier')->nullable(); $t->string('property_state')->nullable(); $t->timestamps();
        });
        \Illuminate\Support\Facades\Schema::create('tenant_applications', function ($t) {
            $t->id(); $t->string('application_id')->nullable(); $t->unsignedBigInteger('property_id');
            $t->unsignedBigInteger('tenant_id'); $t->timestamps();
        });
        \Illuminate\Support\Facades\DB::table('users')->insert([
            ['id' => 30, 'name' => 'Lara Landlord', 'email' => 'landlord@example.test', 'role' => 'landlord', 'landlord_id' => 'LL-30', 'tenant_id' => null],
            ['id' => 40, 'name' => 'Tom Tenant', 'email' => 'tenant@example.test', 'role' => 'tenant', 'landlord_id' => null, 'tenant_id' => 'TN-40'],
        ]);
        \Illuminate\Support\Facades\DB::table('properties')->insert(['id' => 20, 'user_id' => 30, 'property_title' => 'Maple Flat', 'property_identifier' => 'PR-20', 'property_state' => 'Ontario']);
        \Illuminate\Support\Facades\DB::table('tenant_applications')->insert(['id' => 10, 'application_id' => 'PA-000010', 'property_id' => 20, 'tenant_id' => 40]);
        config(['services.credibled.base_url' => 'https://credibled.test/', 'services.credibled.api_key' => 'sb_x', 'app.name' => 'AssuredRent']);
        \App\Support\Settings::put(['ADMIN_EMAILS' => 'admin@example.test']);
    }

    private function paidCheck(array $attrs = []): CriminalRecordCheck
    {
        return CriminalRecordCheck::create($attrs + [
            'application_id' => 10, 'property_id' => 20, 'landlord_id' => 30, 'tenant_id' => 40,
            'level' => 'enhanced', 'credibled_check_type_uuid' => 'type-enh',
            'amount_cents' => 5999, 'credibled_amount_cents' => 3500,
            'status' => CriminalRecordCheck::STATUS_SUCCEEDED, 'paid_at' => now(),
        ]);
    }

    public function test_webhook_updates_the_matching_check_and_marks_the_event_processed(): void
    {
        $check = $this->paidCheck(['credibled_check_uuid' => 'chk-1', 'credibled_status' => 'Waiting On Candidate']);

        $this->postJson('/webhooks/credibled', [
            'uuid' => 'chk-1',
            'data_type' => 'background_check',
            'application_status' => 'Complete',
            'scan_list' => [['status' => 'Complete', 'result' => 'Cleared']],
        ])->assertOk();

        $check->refresh();
        $this->assertSame('Complete', $check->credibled_status);
        $this->assertSame('Cleared', $check->credibled_result);
        $this->assertNotNull($check->completed_at);
        $this->assertSame(['success', 'Clear'], CriminalRecordCheck::badgeFor($check));
        $this->assertNotNull(CredibledWebhookEvent::sole()->processed_at);
    }

    public function test_webhook_for_unknown_uuid_is_stored_but_left_unprocessed(): void
    {
        $this->postJson('/webhooks/credibled', ['uuid' => 'nobody', 'application_status' => 'In Progress'])->assertOk();

        $this->assertNull(CredibledWebhookEvent::sole()->processed_at);
    }

    public function test_fulfil_creates_the_credibled_check_and_sends_three_emails_once(): void
    {
        Mail::fake();
        Http::fake(['credibled.test/*' => Http::response([
            'uuid' => 'new-uuid', 'application_status' => 'Waiting On Candidate',
            'application_url' => 'https://example.test/apply', 'cred_application_url' => null, 'score' => 'None',
        ], 201)]);

        $check = $this->paidCheck();
        $service = $this->app->make(CriminalRecordCheckService::class);

        $this->assertTrue($service->fulfil($check));
        $this->assertFalse($service->fulfil($check->fresh()), 'second call must be a no-op');

        $check->refresh();
        $this->assertSame('new-uuid', $check->credibled_check_uuid);
        $this->assertSame('https://example.test/apply', $check->credibled_application_url);
        $this->assertSame(['warning', 'Waiting on tenant'], CriminalRecordCheck::badgeFor($check));
        $this->assertNotNull($check->invoiced_at);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['email'] === 'tenant@example.test' && $r['check_types'] === ['type-enh']);

        Mail::assertSent(CriminalRecordCheckInvoiceMail::class, fn ($m) => $m->hasTo('landlord@example.test'));
        Mail::assertSent(CriminalRecordCheckAdminMail::class, fn ($m) => $m->hasTo('admin@example.test'));
        Mail::assertSent(\App\Mail\CriminalRecordCheckTenantMail::class, fn ($m) => $m->hasTo('tenant@example.test'));
        Mail::assertSentCount(3);

        // the three emails render
        foreach ([new CriminalRecordCheckInvoiceMail($check), new CriminalRecordCheckAdminMail($check), new \App\Mail\CriminalRecordCheckTenantMail($check)] as $mail) {
            $html = $mail->render();
            $this->assertStringContainsString('Tom Tenant', $html);
        }
        $this->assertStringContainsString('72 hours', (new CriminalRecordCheckInvoiceMail($check))->render());
        $this->assertStringContainsString('https://example.test/apply', (new \App\Mail\CriminalRecordCheckTenantMail($check))->render());
    }

    public function test_fulfil_keeps_the_payment_when_credibled_fails(): void
    {
        Mail::fake();
        Http::fake(['credibled.test/*' => Http::response(['detail' => 'boom'], 500)]);

        $check = $this->paidCheck();
        $this->assertTrue($this->app->make(CriminalRecordCheckService::class)->fulfil($check));

        $check->refresh();
        $this->assertSame(CriminalRecordCheck::STATUS_SUCCEEDED, $check->status);
        $this->assertNull($check->credibled_check_uuid);
        $this->assertStringContainsString('HTTP 500', $check->credibled_error);
        $this->assertSame(['danger', 'Failed'], CriminalRecordCheck::badgeFor($check));
        Mail::assertSent(CriminalRecordCheckAdminMail::class, fn ($m) => str_contains($m->render(), 'Action needed'));
        Mail::assertNotSent(\App\Mail\CriminalRecordCheckTenantMail::class);
    }

    public function test_unpaid_check_is_never_fulfilled(): void
    {
        $check = $this->paidCheck(['status' => CriminalRecordCheck::STATUS_CREATED, 'paid_at' => null]);

        $this->assertFalse($this->app->make(CriminalRecordCheckService::class)->fulfil($check));
        $this->assertNull($check->fresh()->fulfilled_at);
        $this->assertSame(['secondary', 'Payment pending'], CriminalRecordCheck::badgeFor($check));
    }
}
