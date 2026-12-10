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
use Exception;
use Psr\Http\Message\ResponseInterface;

class TwilioMessagingProvider extends ProviderBase
{
    protected Uri $uri;

    #[\Override]
    public static function schema(): array
    {
        return ['twilio'];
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
     * @throws Exception
     */
    #[\Override]
    public function send(string|Phone $to, Message $envelope): ReturnObject
    {
        return $this->sendAsync($to, $envelope)->await();
    }

    #[\Override]
    public function sendAsync(string|Phone $to, Message $envelope): HttpPromise
    {
        return HttpPromise::try(fn() => $this->sendRequestAsync($to, $envelope));
    }

    /**
     * @throws Exception
     */
    protected function sendRequestAsync(string|Phone $to, Message $envelope): HttpPromise
    {
        if (empty($envelope->getSender())) {
            throw new Exception("The 'sender' is required");
        }

        if (is_string($to)) {
            $to = Phone::fromString($to, new USPhoneFormat());
        }

        $toStr = $to->withPlusPrefix()->withCountryCode()->hydrate();
        if (is_string($envelope->getSender())) {
            $from = Phone::fromString($envelope->getSender(), $to->getPhoneFormat());
        } else {
            $from = $envelope->getSender();
        }

        $from = $from->withPlusPrefix()->withCountryCode()->hydrate();
        $request = RequestFormUrlEncoded::build(
            new Uri("https://api.twilio.com/2010-04-01/Accounts/" . $this->uri->getUsername() . "/Messages.json"),
            [
                'To' => $toStr,
                'From' => $from,
                "Body" => $envelope->getBody()
            ]
        );
        return $this->sendHttpRequestAsync(HttpClient::getInstance()->withCurlOption(CURLOPT_USERPWD, $this->uri->getUsername() . ":" . $this->uri->getPassword()), $request)
            ->then(fn(ResponseInterface $response) => new ReturnObject(
                $response->getStatusCode() == 201 || $response->getStatusCode() == 200,
                $response->getBody()->getContents()
            ));
    }
}
