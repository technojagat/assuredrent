<?php

namespace Tests\Unit\Credibled;

use App\Support\Credibled\WebhookSignature;
use PHPUnit\Framework\TestCase;

// add/update by tanmay das 11-12-26: expected strings and digests below were produced with Python 3.11
// json.dumps(json.loads(RAW), sort_keys=True) and hmac.new(b"test-secret", ..., hashlib.sha256).hexdigest()
class WebhookSignatureTest extends TestCase
{
    private const SECRET = 'test-secret';

    private const RAW = <<<'JSON'
{"uuid":"3f2b9c1e-aaaa-4bbb-8ccc-1234567890ab","email":"josé@example.com","scan_type":"Criminal Record Check","data_type":"background_check","application_status":"Complete","scan_list":[{"status":"Complete","result":"Clear","score":1.0,"ratio":0.00001,"big":1e16,"n":3,"flag":true,"note":null,"url":"https://x.com/a/b","emoji":"\ud83d\ude00","ctl":"a\tb\u007f","empty_obj":{},"empty_list":[]}],"created_at":"2026-12-11T10:00:00Z","updated_at":"2026-12-11T10:05:00Z","Zeta":1,"alpha":-0.5}
JSON;

    private const CANONICAL = <<<'JSON'
{"Zeta": 1, "alpha": -0.5, "application_status": "Complete", "created_at": "2026-12-11T10:00:00Z", "data_type": "background_check", "email": "jos\u00e9@example.com", "scan_list": [{"big": 1e+16, "ctl": "a\tb\u007f", "emoji": "\ud83d\ude00", "empty_list": [], "empty_obj": {}, "flag": true, "n": 3, "note": null, "ratio": 1e-05, "result": "Clear", "score": 1.0, "status": "Complete", "url": "https://x.com/a/b"}], "scan_type": "Criminal Record Check", "updated_at": "2026-12-11T10:05:00Z", "uuid": "3f2b9c1e-aaaa-4bbb-8ccc-1234567890ab"}
JSON;

    private const CANONICAL_SIG = '7ca5493e4821be6362972af4ab23548f444c27ee457a70b6dd680aa43ccf9606';
    private const RAW_SIG = '21a0f5dd36c34f01f7b07ee3819879c743a40b19efab748563f00c54fea0e2b8';

    public function test_canonical_form_matches_python_json_dumps_sort_keys(): void
    {
        $this->assertSame(self::CANONICAL, WebhookSignature::canonicalFromRaw(self::RAW));
    }

    public function test_floats_match_python_repr(): void
    {
        $cases = [
            '0.1' => '0.1',
            '1.5e-5' => '1.5e-05',
            '123456789012345.6' => '123456789012345.6',
            '1e15' => '1000000000000000.0',
            '2.5e22' => '2.5e+22',
            '5e-324' => '5e-324',
            '1.7976931348623157e308' => '1.7976931348623157e+308',
            '0.0001' => '0.0001',
            '100.0' => '100.0',
            '-0.0' => '-0.0',
            '0.3333333333333333' => '0.3333333333333333',
        ];

        foreach ($cases as $json => $expected) {
            $this->assertSame($expected, WebhookSignature::canonicalFromRaw($json), "float {$json}");
        }
    }

    public function test_signature_over_canonical_form_is_accepted(): void
    {
        $this->assertSame(WebhookSignature::MODE_CANONICAL, WebhookSignature::verify(self::RAW, self::CANONICAL_SIG, self::SECRET));
        $this->assertSame(WebhookSignature::MODE_CANONICAL, WebhookSignature::verify(self::RAW, strtoupper(self::CANONICAL_SIG), self::SECRET));
    }

    public function test_signature_over_raw_body_is_accepted(): void
    {
        $this->assertSame(WebhookSignature::MODE_RAW, WebhookSignature::verify(self::RAW, self::RAW_SIG, self::SECRET));
    }

    public function test_invalid_missing_or_wrong_secret_is_rejected(): void
    {
        $this->assertNull(WebhookSignature::verify(self::RAW, str_repeat('0', 64), self::SECRET));
        $this->assertNull(WebhookSignature::verify(self::RAW, null, self::SECRET));
        $this->assertNull(WebhookSignature::verify(self::RAW, '', self::SECRET));
        $this->assertNull(WebhookSignature::verify(self::RAW, self::CANONICAL_SIG, 'other-secret'));
        $this->assertNull(WebhookSignature::verify(self::RAW, self::CANONICAL_SIG, ''));
        $this->assertNull(WebhookSignature::verify(self::RAW . ' tampered', self::RAW_SIG, self::SECRET));
    }
}
