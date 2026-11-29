<?php

declare(strict_types=1);

namespace App\Domain\Catalog\ValueObject;

use InvalidArgumentException;

final class Sku
{
    private function __construct(private readonly string $value)
    {
        if (preg_match('/^[A-Z0-9][A-Z0-9_-]{2,63}$/D', $value) !== 1) {
            throw new InvalidArgumentException('SKU must contain 3-64 letters, digits, underscores or hyphens.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self(strtoupper(trim($value)));
    }

    public function toString(): string
    {
        return $this->value;
    }
}
