<?php

declare(strict_types=1);

namespace App\Domain\Catalog\ValueObject;

use InvalidArgumentException;

final class Money
{
    public function __construct(
        private readonly int $amountMinor,
        private readonly string $currency
    ) {
        if ($amountMinor < 0) {
            throw new InvalidArgumentException('Price cannot be negative.');
        }

        if (preg_match('/^[A-Z]{3}$/D', $currency) !== 1) {
            throw new InvalidArgumentException('Currency must be a three-letter ISO code.');
        }
    }

    public static function of(int $amountMinor, string $currency): self
    {
        return new self($amountMinor, strtoupper($currency));
    }

    public function amountMinor(): int
    {
        return $this->amountMinor;
    }

    public function currency(): string
    {
        return $this->currency;
    }
}
