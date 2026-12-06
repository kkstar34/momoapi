<?php

namespace Kouyatekarim\Momoapi\Tests;

use Kouyatekarim\Momoapi\Products\Collection;
use Kouyatekarim\Momoapi\Responses\Token;
use Kouyatekarim\Momoapi\Responses\TransactionStatus;
use PHPUnit\Framework\TestCase;

class CollectionTest extends TestCase
{
    private function options(array $extra = [])
    {
        return $extra + [
            'subscriptionKey' => 'sub-key',
            'xReferenceId' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479',
        ];
    }

    public function testRequiresSubscriptionKey()
    {
        $this->expectException(\InvalidArgumentException::class);
        Collection::create(['xReferenceId' => 'x']);
    }

    public function testRequiresReferenceId()
    {
        $this->expectException(\InvalidArgumentException::class);
        Collection::create(['subscriptionKey' => 'x']);
    }

    public function testSandboxIsTheDefault()
    {
        $this->assertSame('https://sandbox.momodeveloper.mtn.com', Collection::create($this->options())->getBaseUrl());
    }

    public function testProductionUrlForOtherEnvironments()
    {
        $product = Collection::create($this->options(['environment' => 'mtnivorycoast']));
        $this->assertSame('https://proxy.momoapi.mtn.com', $product->getBaseUrl());
    }

    public function testCustomBaseUrl()
    {
        $product = Collection::create($this->options(['baseUrl' => 'https://example.test/']));
        $this->assertSame('https://example.test', $product->getBaseUrl());
    }

    public function testUuidIsVersion4()
    {
        $uuid = Collection::create($this->options())->getUuid();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $uuid);
    }

    public function testPartyIdGetsIvorianPrefixByDefault()
    {
        $this->assertSame('2250700000000', Collection::create($this->options())->formatPartyId('07 00 00 00 00'));
    }

    public function testPartyIdIsNotPrefixedTwice()
    {
        $this->assertSame('2250700000000', Collection::create($this->options())->formatPartyId('+225 0700000000'));
    }

    public function testOtherCountryCode()
    {
        $product = Collection::create($this->options(['countryCode' => '233']));
        $this->assertSame('233241234567', $product->formatPartyId('241234567'));
    }

    public function testUnknownOptionsAreIgnored()
    {
        $product = Collection::create($this->options(['doesNotExist' => 1]));
        $this->assertFalse(property_exists($product, 'doesNotExist'));
    }

    public function testRequestToPayNeedsAToken()
    {
        $this->expectException(\InvalidArgumentException::class);
        Collection::create($this->options())->requestToPay('1', '0700000000', 100, 'XOF');
    }

    public function testResponsesAreHydratedFromArrays()
    {
        $token = Token::create(['access_token' => 'abc', 'token_type' => 'access_token', 'expires_in' => 3600]);
        $this->assertSame('abc', $token->getAccessToken());

        $status = TransactionStatus::create(['status' => 'SUCCESSFUL', 'amount' => '100']);
        $this->assertSame('SUCCESSFUL', $status->getStatus());
    }
}
