<?php

namespace Tests\Unit\Credibled;

use App\Services\Credibled\CredibledClient;
use App\Services\Credibled\CredibledConnectionException;
use App\Services\Credibled\CredibledDuplicateException;
use App\Services\Credibled\CredibledException;
use App\Services\CriminalRecordCheckService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

// add/update by tanmay das 11-12-26: Credibled API client + result parsing (no real HTTP calls)
class CredibledClientTest extends TestCase
{
    private function client(): CredibledClient
    {
        return new CredibledClient('https://credibled.test/api/external/v1/', 'sb_unit_test_key', 5);
    }

    public function test_create_check_sends_key_and_body_and_returns_the_object(): void
    {
        Http::fake([
            'credibled.test/*' => Http::response([
                'uuid' => 'abc-123',
                'application_status' => 'Waiting On Candidate',
                'application_url' => 'https://example.test/apply',
                'cred_application_url' => null,
            ], 201),
        ]);

        $data = $this->client()->createCheck('tenant@example.com', ['type-uuid'], ['force_create' => true]);

        $this->assertSame('abc-123', $data['uuid']);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://credibled.test/api/external/v1/checks/'
                && $request->method() === 'POST'
                && $request->hasHeader('X-API-Key', 'sb_unit_test_key')
                && $request['check_category'] === 'background'
                && $request['email'] === 'tenant@example.com'
                && $request['check_types'] === ['type-uuid']
                && $request['send_email'] === true
                && $request['force_create'] === true;
        });
    }

    public function test_duplicate_returns_existing_uuid(): void
    {
        Http::fake(['credibled.test/*' => Http::response(['detail' => 'Duplicate', 'existing_check_uuid' => 'old-uuid'], 409)]);

        try {
            $this->client()->createCheck('tenant@example.com', ['type-uuid']);
            $this->fail('Expected a duplicate exception');
        } catch (CredibledDuplicateException $e) {
            $this->assertSame(409, $e->status);
            $this->assertSame('old-uuid', $e->existingUuid());
        }
    }

    public function test_payment_required_is_a_typed_error_with_code(): void
    {
        Http::fake(['credibled.test/*' => Http::response(['code' => 'PAYMENT_METHOD_REQUIRED', 'detail' => 'Add a card'], 402)]);

        try {
            $this->client()->createCheck('tenant@example.com', ['type-uuid']);
            $this->fail('Expected an exception');
        } catch (CredibledException $e) {
            $this->assertNotInstanceOf(CredibledDuplicateException::class, $e);
            $this->assertSame(402, $e->status);
            $this->assertSame('PAYMENT_METHOD_REQUIRED', $e->errorCode);
        }
    }

    public function test_missing_configuration_throws_connection_exception(): void
    {
        $this->expectException(CredibledConnectionException::class);
        (new CredibledClient('https://credibled.test/', '', 5))->status('x');
    }

    public function test_status_url_and_wrapped_data(): void
    {
        Http::fake(['credibled.test/*' => Http::response(['data' => ['uuid' => 'u1', 'application_status' => 'In Progress']], 200)]);

        $data = $this->client()->status('u1');

        $this->assertSame('In Progress', $data['application_status']);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://credibled.test/api/external/v1/background-checks/u1/status/');
    }

    public function test_result_extraction(): void
    {
        // shape seen from the sandbox: top-level score "None" while waiting
        $this->assertSame('None', CriminalRecordCheckService::extractResult(['score' => 'None', 'check_statuses' => [['score' => 'None']]]));
        $this->assertSame('Cleared', CriminalRecordCheckService::extractResult(['score' => 'None', 'check_statuses' => [['score' => 'Cleared']]]));
        $this->assertSame('Review', CriminalRecordCheckService::extractResult(['scan_list' => [['result' => 'Cleared'], ['result' => 'Review']]]));
        $this->assertNull(CriminalRecordCheckService::extractResult(['application_status' => 'In Progress']));
    }
}
