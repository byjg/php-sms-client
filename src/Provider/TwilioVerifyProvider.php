<?php

namespace ByJG\SmsClient\Provider;

use ByJG\SmsClient\Phone;
use ByJG\SmsClient\PhoneFormat\USPhoneFormat;
use ByJG\WebRequest\Exception\MessageException;
use ByJG\WebRequest\Exception\NetworkException;
use ByJG\WebRequest\Exception\RequestException;
use ByJG\WebRequest\Helper\RequestFormUrlEncoded;
use ByJG\WebRequest\HttpClient;
use ByJG\WebRequest\HttpPromise;
use ByJG\Util\Uri;
use ByJG\SmsClient\Message;
use ByJG\SmsClient\ReturnObject;
use Psr\Http\Message\ResponseInterface;

final class TwilioVerifyProvider extends ProviderBase
{
    protected Uri $uri;

    #[\Override]
    public static function schema(): array
    {
        return ['twilio_verify'];
    }

    #[\Override]
    public function setUp(Uri $uri): void
    {
        $this->uri = $uri;
    }

    /**
     * @throws NetworkException
     * @throws RequestException
     * @throws MessageException
     */
    #[\Override]
    public function send(string|Phone $to, Message $envelope): ReturnObject
    {
        return $this->sendAsync($to, $envelope)->await();
    }

    #[\Override]
    public function sendAsync(string|Phone $to, Message $envelope): HttpPromise
    {
        return HttpPromise::try(function () use ($to, $envelope) {
            if (is_string($to)) {
                $to = Phone::fromString($to, new USPhoneFormat());
            }

            if (empty($envelope->getBody())) {
                return $this->sendVerify($to);
            } else {
                return $this->sendVerifyCheck($to, $envelope);
            }
        });
    }

    /**
     * @throws NetworkException
     * @throws RequestException
     * @throws MessageException
     */
    protected function sendVerify(Phone $to): HttpPromise
    {
        $request = RequestFormUrlEncoded::build(
            new Uri("https://verify.twilio.com/v2/Services/" . $this->uri->getHost() . "/Verifications"),
            [
                'To' => $to->withPlusPrefix()->withCountryCode()->hydrate(),
                "Channel" => "sms"
            ]
        );

        return $this->sendHttpRequestAsync(HttpClient::getInstance()->withCurlOption(CURLOPT_USERPWD, $this->uri->getUsername() . ":" . $this->uri->getPassword()), $request)
            ->then(fn(ResponseInterface $response) => new ReturnObject($response->getStatusCode() == 201, $response->getBody()->getContents()));
    }

    /**
     * @throws NetworkException
     * @throws RequestException
     * @throws MessageException
     */
    protected function sendVerifyCheck(Phone $to, Message $envelope): HttpPromise
    {
        $request = RequestFormUrlEncoded::build(
            new Uri("https://verify.twilio.com/v2/Services/" . $this->uri->getHost() . "/VerificationCheck"),
            [
                'To' => $to->withPlusPrefix()->withCountryCode()->hydrate(),
                "Code" => $envelope->getBody()
            ]
        );

        return $this->sendHttpRequestAsync(HttpClient::getInstance()->withCurlOption(CURLOPT_USERPWD, $this->uri->getUsername() . ":" . $this->uri->getPassword()), $request)
            ->then(fn(ResponseInterface $response) => new ReturnObject($response->getStatusCode() == 200, $response->getBody()->getContents()));
   }
}
