<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

use App\Adapter\Out\Search\OpenSearch\OpenSearchProductDocument;
use App\Application\Ports\Out\ProductSearchInterface;
use App\Domain\Catalog\Product;
use RuntimeException;

/**
 * ProductSearchInterface over the native HTTP client: the same requests and documents as the
 * opensearch-php SDK adapter, without the SDK, Guzzle and PSR-7 layers (~60 us instead of ~200-230 us
 * of CPU per search request in the benchmarks).
 */
final class NativeOpenSearchProductSearch implements ProductSearchInterface
{
    private readonly string $indexPath;

    public function __construct(
        private readonly NativeHttpTransport $http,
        string $index,
        private readonly bool $refresh = false,
    ) {
        $this->indexPath = '/' . rawurlencode($index);
    }

    public function ensureIndex(): void
    {
        [$status] = $this->http->request('HEAD', $this->indexPath);
        if ($status === 200) {
            return;
        }
        if ($status !== 404) {
            throw new RuntimeException(sprintf('OpenSearch index check failed with HTTP %d', $status));
        }
        $this->expect(200, 'PUT', $this->indexPath, OpenSearchProductDocument::indexDefinition());
    }

    public function index(Product $product): void
    {
        $path = $this->indexPath . '/_doc/' . rawurlencode($product->id()->toString())
            . '?refresh=' . ($this->refresh ? 'true' : 'false');
        $this->expect([200, 201], 'PUT', $path, OpenSearchProductDocument::serialize($product));
    }

    public function search(string $query, int $limit): array
    {
        $response = $this->expect(200, 'POST', $this->indexPath . '/_search', OpenSearchProductDocument::searchBody($query, $limit));

        return OpenSearchProductDocument::hydrateHits($response);
    }

    /** @param int|list<int> $expected */
    private function expect(int|array $expected, string $method, string $path, array $payload): array
    {
        [$status, $body] = $this->http->request($method, $path, json_encode($payload, JSON_THROW_ON_ERROR));
        if (! in_array($status, (array) $expected, true)) {
            throw new RuntimeException(sprintf('OpenSearch %s %s failed with HTTP %d: %s', $method, $path, $status, substr($body, 0, 500)));
        }

        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
