<?php

namespace Tests\Provider;

use ByJG\SmsClient\Message;
use ByJG\SmsClient\Phone;
use ByJG\SmsClient\PhoneFormat\BrazilianPhoneFormat;
use ByJG\SmsClient\PhoneFormat\USPhoneFormat;
use ByJG\SmsClient\Provider\ByJGSmsProvider;
use ByJG\SmsClient\Provider\TwilioMessagingProvider;
use ByJG\Util\Uri;
use ByJG\WebRequest\Exception\MessageException;
use ByJG\WebRequest\HttpPromise;
use ByJG\WebRequest\Psr7\MemoryStream;
use ByJG\WebRequest\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

/**
 * A phone number given as a string with a leading "+" (E.164) is read with the format of its own
 * country code; without "+" it is read with the format of the provider (or of the recipient).
 */
final class StringPhoneCountryTest extends TestCase
{
    /**
     * The form fields of the request the provider sends; nothing goes out.
     *
     * @param class-string $providerClass
     * @return array<string, string>
     */
    protected function sentFields(string $providerClass, string|Phone $to, Message $message): array
    {
        $provider = match ($providerClass) {
            ByJGSmsProvider::class => new class extends ByJGSmsProvider {
                public ?RequestInterface $request = null;

                #[\Override]
                protected function sendHttpRequestAsync(ClientInterface $client, RequestInterface $request): HttpPromise
                {
                    $this->request = $request;
                    return HttpPromise::resolve((new Response(200))->withBody(new MemoryStream('OK|0,Delivery')));
                }
            },
            TwilioMessagingProvider::class => new class extends TwilioMessagingProvider {
                public ?RequestInterface $request = null;

                #[\Override]
                protected function sendHttpRequestAsync(ClientInterface $client, RequestInterface $request): HttpPromise
                {
                    $this->request = $request;
                    return HttpPromise::resolve((new Response(201))->withBody(new MemoryStream('{}')));
                }
            },
        };
        $provider->setUp(new Uri('test://user:password@service'));
        $provider->send($to, $message);

        parse_str((string)$provider->request?->getBody(), $fields);
        /** @var array<string, string> $fields */
        return $fields;
    }

    public function testByJGReadsAStringWithoutPlusAsBrazilian(): void
    {
        $fields = $this->sentFields(ByJGSmsProvider::class, '21987654321', new Message('Hi'));

        $this->assertSame('21', $fields['ddd']);
        $this->assertSame('987654321', $fields['celular']);
    }

    public function testByJGReadsABrazilianE164String(): void
    {
        $fields = $this->sentFields(ByJGSmsProvider::class, '+5521987654321', new Message('Hi'));

        $this->assertSame('21', $fields['ddd']);
        $this->assertSame('987654321', $fields['celular']);
    }

    public function testByJGRejectsAUsE164StringInsteadOfSendingToBrazil(): void
    {
        $this->expectException(MessageException::class);
        $this->expectExceptionMessage('The phone number must be in Brazilian format');

        $this->sentFields(ByJGSmsProvider::class, '+12129121234', new Message('Hi'));
    }

    public function testTwilioReadsABrazilianE164Recipient(): void
    {
        $fields = $this->sentFields(
            TwilioMessagingProvider::class,
            '+5521987654321',
            (new Message('Hi'))->withSender('+12129121235')
        );

        $this->assertSame('+5521987654321', $fields['To']);
        $this->assertSame('+12129121235', $fields['From']);
    }

    public function testTwilioReadsAnE164SenderWithItsOwnCountry(): void
    {
        $fields = $this->sentFields(
            TwilioMessagingProvider::class,
            Phone::phone('21987654321', new BrazilianPhoneFormat()),
            (new Message('Hi'))->withSender('+12129121235')
        );

        $this->assertSame('+5521987654321', $fields['To']);
        $this->assertSame('+12129121235', $fields['From']);
    }

    public function testTwilioReadsASenderWithoutPlusWithTheRecipientCountry(): void
    {
        $fields = $this->sentFields(
            TwilioMessagingProvider::class,
            Phone::phone('21987654321', new BrazilianPhoneFormat()),
            (new Message('Hi'))->withSender('21987650000')
        );

        $this->assertSame('+5521987650000', $fields['From']);
    }

    public function testTwilioReadsARecipientWithoutPlusAsUs(): void
    {
        $fields = $this->sentFields(
            TwilioMessagingProvider::class,
            '2129121234',
            (new Message('Hi'))->withSender('2129121235')
        );

        $this->assertSame('+12129121234', $fields['To']);
        $this->assertSame('+12129121235', $fields['From']);
    }

    public function testFromStringReadsAnE164NumberWithItsOwnCountry(): void
    {
        $phone = Phone::fromString('+55 (21) 98765-4321', new USPhoneFormat());

        $this->assertInstanceOf(BrazilianPhoneFormat::class, $phone->getPhoneFormat());
        $this->assertSame('+5521987654321', $phone->hydrate());
    }

    public function testFromStringReadsANumberWithoutPlusWithTheGivenFormat(): void
    {
        $phone = Phone::fromString('2129121234', new USPhoneFormat());

        $this->assertInstanceOf(USPhoneFormat::class, $phone->getPhoneFormat());
        $this->assertSame('+12129121234', $phone->hydrate());
    }

    public function testAnE164StringOfAnotherCountryIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->sentFields(TwilioMessagingProvider::class, '+442071234567', (new Message('Hi'))->withSender('+12129121235'));
    }
}
