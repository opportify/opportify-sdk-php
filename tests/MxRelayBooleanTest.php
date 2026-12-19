<?php

use OpenAPI\Client\Model\EmailDNS as InsightsEmailDNS;
use OpenAPI\Client\ObjectSerializer as InsightsSerializer;
use OpenAPI\FraudIntel\Client\Model\EmailDNS as FraudEmailDNS;
use OpenAPI\FraudIntel\Client\ObjectSerializer as FraudSerializer;
use PHPUnit\Framework\TestCase;

/**
 * The API returns emailDNS.mxRelay as a boolean. While the models declared it as a
 * string, false was converted to '' and true to '1'.
 */
class MxRelayBooleanTest extends TestCase
{
    /**
     * @dataProvider mxRelayValues
     */
    public function test_mx_relay_stays_a_boolean(string $serializer, string $model, bool $mxRelay, string $category): void
    {
        $data = json_decode((string) json_encode([
            'mx' => ['0 mx1.example.com'],
            'spfValid' => true,
            'dkimConfigured' => true,
            'dmarcValid' => true,
            'mxRelay' => $mxRelay,
            'mxRelayCategory' => $category,
        ]));

        $emailDns = $serializer::deserialize($data, '\\'.$model);

        $this->assertInstanceOf($model, $emailDns);
        $this->assertSame($mxRelay, $emailDns->getMxRelay());
        $this->assertSame($category, $emailDns->getMxRelayCategory());
        $this->assertTrue($emailDns->valid());
        $this->assertSame($mxRelay, json_decode((string) json_encode($emailDns))->mxRelay);
    }

    public static function mxRelayValues(): array
    {
        return [
            'insights, no relay' => [InsightsSerializer::class, InsightsEmailDNS::class, false, ''],
            'insights, relay' => [InsightsSerializer::class, InsightsEmailDNS::class, true, 'security-gateway'],
            'fraud, no relay' => [FraudSerializer::class, FraudEmailDNS::class, false, ''],
            'fraud, relay' => [FraudSerializer::class, FraudEmailDNS::class, true, 'security-gateway'],
        ];
    }
}
