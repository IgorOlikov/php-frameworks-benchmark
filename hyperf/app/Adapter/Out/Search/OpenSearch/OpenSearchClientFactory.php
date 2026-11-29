<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch;

use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\HttpFactory;
use Hyperf\Coroutine\Coroutine;
use Hyperf\Guzzle\ClientFactory as GuzzleClientFactory;
use Hyperf\Guzzle\PoolHandler;
use Hyperf\Pool\SimplePool\PoolFactory;
use OpenSearch\Client;
use OpenSearch\EndpointFactory;
use OpenSearch\RequestFactory;
use OpenSearch\Serializers\SmartSerializer;
use OpenSearch\TransportFactory;

final class OpenSearchClientFactory
{
    public function __construct(
        private readonly GuzzleClientFactory $clientFactory,
        private readonly PoolFactory $poolFactory,
    ) {
    }

    public function create(array $settings): Client
    {
        $options = [
            'base_uri' => $settings['host'],
            'connect_timeout' => (float) $settings['connect_timeout'],
            'timeout' => (float) $settings['timeout'],
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ];

        if (Coroutine::inCoroutine()) {
            $options['swoole'] = ['connect_timeout' => $options['connect_timeout']];
            $options['handler'] = HandlerStack::create(new PoolHandler($this->poolFactory, [
                'max_connections' => max(1, (int) $settings['coroutine_concurrency']),
                'wait_timeout' => (float) $settings['pool_wait_timeout'],
            ], isCookiePersistent: false));
        }

        $httpClient = $this->clientFactory->create($options);

        $httpFactory = new HttpFactory();
        $serializer = new SmartSerializer();
        $requestFactory = new RequestFactory($httpFactory, $httpFactory, $httpFactory, $serializer);
        $transport = (new TransportFactory())
            ->setHttpClient($httpClient)
            ->setRequestFactory($requestFactory)
            ->create();

        return new Client($transport, new EndpointFactory($serializer), []);
    }
}
