<?php

use Mockery as m;
use OpenAPI\Client\Api\EmailInsightsApi;
use OpenAPI\Client\Api\IPInsightsApi;
use OpenAPI\Client\Model\AnalyzeEmailRequest;
use OpenAPI\Client\Model\AnalyzeIpRequest;
use OpenAPI\Client\Model\BatchAnalyzeEmailsRequest;
use Opportify\Sdk\EmailInsights;
use Opportify\Sdk\IpInsights;
use PHPUnit\Framework\TestCase;

/**
 * Input checks that must fail before any request is sent, and the boolean
 * coercion applied to the optional flags.
 */
class InputValidationTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    public function test_email_analyze_requires_the_email_parameter()
    {
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldNotReceive('analyzeEmail');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The email parameter is required for analysis.');

        (new EmailInsights('fake_api_key', $api))->analyze(['enableAi' => true]);
    }

    public function test_ip_analyze_requires_the_ip_parameter()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldNotReceive('analyzeIp');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The ip parameter is required for analysis.');

        (new IpInsights('fake_api_key', $api))->analyze(['enableAi' => true]);
    }

    public function test_email_batch_rejects_emails_that_are_not_an_array()
    {
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeEmails');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The emails parameter must be provided as an array.');

        (new EmailInsights('fake_api_key', $api))->batchAnalyze(['emails' => 'jane.doe@example.com']);
    }

    public function test_ip_batch_rejects_ips_that_are_not_an_array()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeIps');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The ips parameter must be provided as an array.');

        (new IpInsights('fake_api_key', $api))->batchAnalyze(['ips' => '192.0.2.1']);
    }

    public function test_email_text_batch_requires_the_text_parameter()
    {
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeEmails');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Text parameter is required for text/plain content type');

        (new EmailInsights('fake_api_key', $api))->batchAnalyze([], 'text/plain');
    }

    public function test_ip_text_batch_requires_the_text_parameter()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeIps');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Text parameter is required for text/plain content type');

        (new IpInsights('fake_api_key', $api))->batchAnalyze([], 'text/plain');
    }

    public function test_email_batch_rejects_unsupported_content_types()
    {
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeEmails');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported content type: application/xml');

        (new EmailInsights('fake_api_key', $api))->batchAnalyze(['emails' => []], 'application/xml');
    }

    public function test_ip_batch_rejects_unsupported_content_types()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldNotReceive('batchAnalyzeIps');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported content type: application/xml');

        (new IpInsights('fake_api_key', $api))->batchAnalyze(['ips' => []], 'application/xml');
    }

    public static function booleanInputProvider(): array
    {
        return [
            'int 1' => [1, true],
            'int 0' => [0, false],
            'string 1' => ['1', true],
            'string 0' => ['0', false],
            'string true' => ['true', true],
            'string false' => ['false', false],
            'string yes' => ['yes', true],
            'string off' => ['off', false],
            'empty string' => ['', false],
        ];
    }

    /**
     * @dataProvider booleanInputProvider
     */
    public function test_email_analyze_coerces_flag_values_to_booleans($input, bool $expected)
    {
        $sent = null;
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldReceive('analyzeEmail')
            ->once()
            ->with(m::on(function ($request) use (&$sent) {
                $sent = $request;

                return $request instanceof AnalyzeEmailRequest;
            }))
            ->andReturn($this->response());

        (new EmailInsights('fake_api_key', $api))->analyze([
            'email' => 'jane.doe@example.com',
            'enableAi' => $input,
            'enable_auto_correction' => $input,
            'enableDomainEnrichment' => $input,
        ]);

        $this->assertSame($expected, $sent->getEnableAi());
        $this->assertSame($expected, $sent->getEnableAutoCorrection());
        $this->assertSame($expected, $sent->getEnableDomainEnrichment());
    }

    /**
     * @dataProvider booleanInputProvider
     */
    public function test_ip_analyze_coerces_flag_values_to_booleans($input, bool $expected)
    {
        $sent = null;
        $api = m::mock(IPInsightsApi::class);
        $api->shouldReceive('analyzeIp')
            ->once()
            ->with(m::on(function ($request) use (&$sent) {
                $sent = $request;

                return $request instanceof AnalyzeIpRequest;
            }))
            ->andReturn($this->response());

        (new IpInsights('fake_api_key', $api))->analyze(['ip' => '192.0.2.1', 'enableAI' => $input]);

        $this->assertSame($expected, $sent->getEnableAi());
    }

    public function test_email_analyze_rejects_values_that_are_not_booleans()
    {
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldNotReceive('analyzeEmail');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid boolean value provided for enableAutoCorrection');

        (new EmailInsights('fake_api_key', $api))->analyze([
            'email' => 'jane.doe@example.com',
            'enableAutoCorrection' => 'maybe',
        ]);
    }

    public function test_ip_analyze_rejects_values_that_are_not_booleans()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldNotReceive('analyzeIp');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid boolean value provided for enable_ai');

        (new IpInsights('fake_api_key', $api))->analyze(['ip' => '192.0.2.1', 'enable_ai' => [true]]);
    }

    public function test_email_json_batch_casts_entries_to_strings_and_keeps_flags()
    {
        $sent = null;
        $api = m::mock(EmailInsightsApi::class);
        $api->shouldReceive('batchAnalyzeEmails')
            ->once()
            ->with(m::on(function ($request) use (&$sent) {
                $sent = $request;

                return $request instanceof BatchAnalyzeEmailsRequest;
            }), 'application/json')
            ->andReturn($this->response());

        (new EmailInsights('fake_api_key', $api))->batchAnalyze([
            'emails' => ['jane.doe@example.com', 42],
            'enableAi' => 'no',
            'enable_auto_correction' => '1',
        ]);

        $this->assertSame(['jane.doe@example.com', '42'], $sent->getEmails());
        $this->assertFalse($sent->getEnableAi());
        $this->assertTrue($sent->getEnableAutoCorrection());
    }

    public function test_export_type_is_lowercased_and_camel_case_key_is_accepted()
    {
        $api = m::mock(IPInsightsApi::class);
        $api->shouldReceive('createIpBatchExport')
            ->once()
            ->with('job-1', m::on(function ($request) {
                return $request->getExportType() === 'csv';
            }))
            ->andReturn($this->response());

        $result = (new IpInsights('fake_api_key', $api))->createBatchExport('  job-1  ', ['exportType' => 'CSV']);

        $this->assertSame('ok', $result->status);
    }

    private function response()
    {
        $response = m::mock();
        $response->shouldReceive('jsonSerialize')->andReturn((object) ['status' => 'ok']);

        return $response;
    }
}
