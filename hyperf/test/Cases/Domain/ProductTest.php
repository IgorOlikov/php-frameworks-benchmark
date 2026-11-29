<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Domain;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ValueObject\Money;
use App\Domain\Catalog\ValueObject\ProductId;
use App\Domain\Catalog\ValueObject\Sku;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 * @coversNothing
 */
final class ProductTest extends TestCase
{
    public function testCreatesProductWithNormalizedSku(): void
    {
        $id = ProductId::generate();
        $product = Product::create(
            $id,
            Sku::fromString('book-001'),
            'Domain-Driven Design',
            'Eric Evans',
            Money::of(459900, 'rub')
        );

        self::assertSame($id->toString(), $product->id()->toString());
        self::assertSame('BOOK-001', $product->sku()->toString());
        self::assertSame(459900, $product->price()->amountMinor());
        self::assertSame('RUB', $product->price()->currency());
        self::assertTrue($product->active());
    }

    public function testGeneratesUuidV4(): void
    {
        $id = ProductId::generate()->toString();

        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D',
            $id
        );
    }

    public function testRejectsNegativePrice(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::of(-1, 'RUB');
    }
}
