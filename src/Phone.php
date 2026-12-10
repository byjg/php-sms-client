<?php

namespace ByJG\SmsClient;

use ByJG\SmsClient\PhoneFormat\BrazilianPhoneFormat;
use ByJG\SmsClient\PhoneFormat\PhoneFormat;
use ByJG\SmsClient\PhoneFormat\USPhoneFormat;
use InvalidArgumentException;

final class Phone
{
    protected string $number;

    protected PhoneFormat $phoneFormat;

    protected bool $plusPrefix = true;

    protected bool $countryCode = true;

    protected function __construct(string $number, PhoneFormat $phoneFormat)
    {
        $this->number = preg_replace('/[^0-9]/', '', $number) ?? '';
        $this->phoneFormat = $phoneFormat;
        if (!str_starts_with($this->number, $phoneFormat->getCountryCode())) {
            $this->number = $phoneFormat->getCountryCode() . $this->number;
        }
    }

    public static function phone(string $number, PhoneFormat $phoneFormat): Phone
    {
        return new Phone($number, $phoneFormat);
    }

    /**
     * A number in E.164 form (leading "+" and country code) is read with the format of its country
     * among the bundled ones (US, Brazil); a number without "+" with $defaultFormat.
     *
     * @throws InvalidArgumentException When the "+" number's country has no bundled format
     */
    public static function fromString(string $number, PhoneFormat $defaultFormat): Phone
    {
        if (!str_starts_with(trim($number), '+')) {
            return new Phone($number, $defaultFormat);
        }

        $digits = preg_replace('/[^0-9]/', '', $number) ?? '';
        foreach ([new USPhoneFormat(), new BrazilianPhoneFormat()] as $phoneFormat) {
            if (str_starts_with($digits, $phoneFormat->getCountryCode())) {
                return new Phone($number, $phoneFormat);
            }
        }

        throw new InvalidArgumentException('No phone format for the country code of ' . $number);
    }

    public function withCountryCode(): self
    {
        $this->countryCode = true;
        return $this;
    }

    public function withNoCountryCode(): self
    {
        $this->countryCode = false;
        return $this;
    }

    public function withPlusPrefix(): self
    {
        $this->plusPrefix = true;
        return $this;
    }

    public function withNoPlusPrefix(): self
    {
        $this->plusPrefix = false;
        return $this;
    }

    public function validate(bool $throwException = true): bool
    {
        if (!preg_match($this->phoneFormat->getValidateRegex(), $this->number)) {
            if ($throwException) {
                throw new InvalidArgumentException('Invalid phone number');
            }
            return false;
        }
        return true;
    }

    public function hydrate(bool $throwException = true): string
    {
        $this->validate($throwException);
        $phone = $this->number;

        if ($this->countryCode) {
            if (!str_starts_with($phone, $this->phoneFormat->getCountryCode())) {
                $phone = $this->phoneFormat->getCountryCode() . $phone;
            }

            if ($this->plusPrefix) {
                $phone = '+' . $phone;
            }
        } elseif (str_starts_with($phone, $this->phoneFormat->getCountryCode())) {
            $phone = substr($phone, strlen($this->phoneFormat->getCountryCode()));
        }

        return $phone;
    }

    public function format(): string|null
    {
        $phone = $this->hydrate();
        return preg_replace($this->phoneFormat->getFormatRegex(), '$1($2)$3-$4', $phone);
    }

    public function getPhoneFormat(): PhoneFormat
    {
        return $this->phoneFormat;
    }
}