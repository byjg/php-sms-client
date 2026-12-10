<?php

namespace Tests\Provider;

use ByJG\SmsClient\Message;
use ByJG\SmsClient\Provider\FakeProvider;
use ByJG\SmsClient\Provider\ProviderFactory;
use PHPUnit\Framework\TestCase;

final class ProviderFactoryTest extends TestCase
{
    public function testRegisterServicesWithAListOfPrefixes(): void
    {
        ProviderFactory::registerProvider(FakeProvider::class);
        ProviderFactory::registerServices("fakesender://default", ["+44", "+49"]);

        // FakeProvider answers "OK": any other provider registered by another test answers otherwise
        $this->assertSame('OK', ProviderFactory::createAndSend("+447911123456", new Message("Hello UK!"))->getRawMessage());
        $this->assertSame('OK', ProviderFactory::createAndSend("+4915112345678", new Message("Hallo!"))->getRawMessage());
    }
}
