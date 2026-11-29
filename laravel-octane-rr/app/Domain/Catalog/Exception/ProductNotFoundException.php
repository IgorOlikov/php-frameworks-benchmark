<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Exception;

use DomainException;

final class ProductNotFoundException extends DomainException
{
    public static function withId(string $id): self
    {
        return new self(sprintf('Product %s was not found.', $id));
    }
}
