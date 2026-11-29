<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Adapter;

use App\Adapter\Out\Search\OpenSearch\OpenSearchClientFactory;
use App\Adapter\Out\Search\OpenSearch\OpenSearchProductSearch;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Hyperf\Contract\ConfigInterface;
use Hyperf\Guzzle\ClientFactory;
use Hyperf\Pool\SimplePool\PoolFactory;
use PHPUnit\Framework\TestCase;

final class OpenSearchProductSearchTest extends TestCase
{
    public function testClientIsCreatedOnFirstSearchAndReused(): void
    {
        $config = $this->createStub(ConfigInterface::class);
        $config->method('get')->willReturn(require BASE_PATH . '/config/autoload/opensearch.php');
        $guzzle = $this->createMock(ClientFactory::class);
        $factory = new OpenSearchClientFactory($guzzle, $this->createStub(PoolFactory::class));

        $response = static fn () => new Response(200, ['Content-Type' => 'application/json'], '{"hits":{"hits":[]}}');
        $creation = self::once();
        $guzzle->expects($creation)->method('create')->willReturn(new Client([
            'handler' => new MockHandler([$response(), $response()]),
        ]));

        $search = new OpenSearchProductSearch($factory, $config);
        self::assertSame(0, $creation->numberOfInvocations());
        self::assertSame([], $search->search('one', 1));
        self::assertSame([], $search->search('two', 1));
    }
}
