<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\HttpFactory;
use OpenSearch\Client;
use OpenSearch\EndpointFactory;
use OpenSearch\RequestFactory;
use OpenSearch\Serializers\SmartSerializer;
use OpenSearch\TransportFactory;

final class OpenSearchClientFactory
{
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

        // FPM releases request-scoped cURL handles. The local Nginx upstream
        // keeps the TCP connections to OpenSearch across PHP requests.
        if (!empty($settings['unix_socket'])) {
            $options['curl'] = [CURLOPT_UNIX_SOCKET_PATH => $settings['unix_socket']];
        }

        $httpClient = new HttpClient($options);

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
