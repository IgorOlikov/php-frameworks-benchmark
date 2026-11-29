<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Adapter\Native;

use App\Adapter\Out\Search\OpenSearch\Native\NativeHttpTransport;
use App\Adapter\Out\Search\OpenSearch\Native\NativeOpenSearchProductSearch;
use App\Adapter\Out\Search\OpenSearch\OpenSearchProductDocument;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @internal
 * @coversNothing
 */
final class NativeOpenSearchProductSearchTest extends TestCase
{
    private const SOURCE = [
        'id' => '00000000-0000-4000-8000-000000000001',
        'sku' => 'PERF-1',
        'name' => 'Saturation Product',
        'description' => 'benchmark',
        'price_minor' => 100,
        'currency' => 'RUB',
        'active' => true,
        'created_at' => '2026-11-01T00:00:00+00:00',
        'updated_at' => '2026-11-02T00:00:00+00:00',
    ];

    public function testSearchSendsTheSdkQueryAndHydratesHits(): void
    {
        $http = $this->transport([[200, json_encode(['hits' => ['hits' => [['_source' => self::SOURCE]]]])]]);
        $products = (new NativeOpenSearchProductSearch($http, 'p idx'))->search('Saturation', 5);

        self::assertSame([['POST', '/p%20idx/_search', json_encode(OpenSearchProductDocument::searchBody('Saturation', 5))]], $http->requests);
        self::assertCount(1, $products);
        self::assertSame(self::SOURCE, OpenSearchProductDocument::serialize($products[0]));
    }

    public function testEmptyQueryIsMatchAllObject(): void
    {
        $http = $this->transport([[200, '{"hits":{"hits":[]}}']]);

        self::assertSame([], (new NativeOpenSearchProductSearch($http, 'idx'))->search('', 20));
        self::assertStringContainsString('"query":{"match_all":{}}', $http->requests[0][2]);
    }

    public function testErrorStatusFails(): void
    {
        $search = new NativeOpenSearchProductSearch($this->transport([[503, 'busy']]), 'idx');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('failed with HTTP 503: busy');
        $search->search('x', 1);
    }

    public function testEnsureIndexCreatesOnlyMissingIndex(): void
    {
        $existing = $this->transport([[200, '']]);
        (new NativeOpenSearchProductSearch($existing, 'idx'))->ensureIndex();
        self::assertSame([['HEAD', '/idx', '']], $existing->requests);

        $missing = $this->transport([[404, ''], [200, '{"acknowledged":true}']]);
        (new NativeOpenSearchProductSearch($missing, 'idx'))->ensureIndex();
        self::assertSame(['PUT', '/idx', json_encode(OpenSearchProductDocument::indexDefinition())], $missing->requests[1]);
    }

    public function testIndexPutsTheDocumentWithRefreshFlag(): void
    {
        $http = $this->transport([[201, '{"result":"created"}']]);
        $product = OpenSearchProductDocument::hydrate(self::SOURCE);
        (new NativeOpenSearchProductSearch($http, 'idx', refresh: true))->index($product);

        self::assertSame([['PUT', '/idx/_doc/' . self::SOURCE['id'] . '?refresh=true', json_encode(self::SOURCE)]], $http->requests);
    }

    /** @param list<array{0: int, 1: string}> $responses */
    private function transport(array $responses): NativeHttpTransport
    {
        return new class($responses) implements NativeHttpTransport {
            public array $requests = [];

            public function __construct(private array $responses)
            {
            }

            public function request(string $method, string $path, string $body = ''): array
            {
                $this->requests[] = [$method, $path, $body];

                return array_shift($this->responses);
            }
        };
    }
}
