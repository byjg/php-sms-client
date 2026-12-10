# Changelog - Version 7.0

## Breaking Changes

- `ProviderInterface` has a new method `sendAsync(string|Phone $to, Message $envelope): HttpPromise`. Providers that
  extend `ProviderBase` get it (it sends with `send()`); a class that implements the interface directly has to add it.

## New Features

- `sendAsync()` returns a `ByJG\WebRequest\HttpPromise` fulfilled with the `ReturnObject`, or rejected with the
  error (it does not throw). The HTTP providers (`ByJGSmsProvider`, `TwilioMessagingProvider`,
  `TwilioVerifyProvider`) send in parallel with `HttpClient::sendAsync()` (curl_multi), so several messages can be
  sent at once with `HttpPromise::all()`; their `send()` is `sendAsync()->await()`. `FakeProvider` and providers
  that only implement `send()` return a promise that is already settled.
- `ProviderFactory::createAndSendAsync()`, the async counterpart of `createAndSend()`. For long lists,
  `HttpPromise::map()` (byjg/webrequest) limits the messages in progress (see `docs/basic-usage.md`).
- `ProviderBase::sendHttpRequestAsync()` (the hook the HTTP providers use, which test mocks override).
  `sendHttpRequest()` is unchanged. See `docs/basic-usage.md` and
  `docs/custom-providers.md`.

## Bug Fixes

- A phone number given as a string was always read with the provider's country: `ByJGSmsProvider` read
  `"+12129121234"` as a Brazilian number and sent the SMS to one, the Twilio providers could not send to a
  `"+55..."` string, and `TwilioMessagingProvider` read a string sender with the recipient's country. A string
  with a leading `+` (E.164) is now read with the format of its country code (US or Brazil), with the new
  `Phone::fromString()`; a string without `+` is read as before. A `+` number that is not of the provider's
  country makes `ByJGSmsProvider` throw `MessageException`, and a `+` number of a country with no bundled
  format throws `InvalidArgumentException`.
- `ProviderFactory::registerServices()` accepted only one prefix, although it registers every prefix of a
  list: it now takes `string|array|null`, e.g. `registerServices($connection, ["+44", "+49"])`.

## Requirements

- PHP 8.3, 8.4, 8.5 and 8.6 are now supported: `"php": ">=8.3 <8.7"`.
  The previous `<8.6` upper bound excluded PHP 8.6, since `<8.6` is exclusive.

### ByJG dependencies

- `byjg/webrequest` is now `^7.0`.

## Toolchain

- PHPUnit updated to `^12.5`.
- Psalm is installed as `psalm/phar` instead of `vimeo/psalm`.

  `vimeo/psalm` lists the PHP versions it supports and no published release includes
  8.6, so as a dev dependency it made `composer install` fail on the 8.6 build job
  before any test ran. `psalm/phar` requires only `php ^8.2` and bundles its own
  dependencies, so it installs on every PHP version in the matrix and cannot conflict
  with the project's. Psalm itself still refuses to *run* on 8.6, which is why the
  Psalm job uses 8.5. `composer psalm` runs it.

- PHPUnit 13 is deliberately **not** used. It requires PHP `>=8.4.1`, breaking the
  8.3 floor.

## Continuous Integration

- The build matrix now includes PHP 8.6.
- The Psalm job runs on PHP 8.5.

## Housekeeping

- `phpunit.xml.dist` renamed to `phpunit.xml`.
