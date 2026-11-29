<?php

declare(strict_types=1);

namespace Tests\Unit\RoadRunner;

use App\Octane\RoadRunner\DirectRoadRunnerClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\StreamFactory;
use Laminas\Diactoros\UploadedFileFactory;
use Laravel\Octane\OctaneResponse;
use Laravel\Octane\RequestContext;
use Laravel\Octane\RoadRunner\RoadRunnerClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Spiral\RoadRunner\Http\HttpWorkerInterface;
use Spiral\RoadRunner\Http\PSR7Worker;
use Spiral\RoadRunner\Http\Request as RoadRunnerRequest;
use Spiral\RoadRunner\WorkerInterface;
use Symfony\Component\HttpFoundation\Cookie;

/** The direct client must produce what Octane's PSR-7 RoadRunnerClient produces. */
final class DirectRoadRunnerClientTest extends TestCase
{
    public static function requests(): array
    {
        $json = ['Content-Type' => ['application/json'], 'Accept' => ['application/json']];

        return [
            'GET with query' => [new RoadRunnerRequest('10.0.0.7', 'HTTP/1.1', 'GET', 'http://127.0.0.1:9601/api/v1/products?q=Saturation&limit=20',
                ['Host' => ['127.0.0.1:9601'], 'Accept' => ['application/json'], 'User-Agent' => ['k6']], [], [], [], ['q' => 'Saturation', 'limit' => '20'])],
            'GET array query and repeated header' => [new RoadRunnerRequest('10.0.0.7', 'HTTP/1.1', 'GET', 'http://localhost/api/v1/products?q[]=x&limit=',
                ['Host' => ['localhost'], 'X-Multi' => ['a', 'b']], [], [], [], ['q' => ['x'], 'limit' => ''])],
            'POST JSON body' => [new RoadRunnerRequest('10.0.0.7', 'HTTP/1.1', 'POST', 'http://localhost:8080/api/v1/products',
                ['Host' => ['localhost:8080'], 'Content-Length' => ['41']] + $json, [], [], [], [], '{"sku":"SKU-1","price_minor":100,"a":true}')],
            'POST form parsed by RoadRunner' => [new RoadRunnerRequest('10.0.0.7', 'HTTP/1.1', 'POST', 'https://example.test/form?x=1',
                ['Host' => ['example.test'], 'Content-Type' => ['application/x-www-form-urlencoded']], ['session' => 'abc'], [], ['ipAddress' => '192.0.2.5'], ['x' => '1'], '{"name":"N","tags":["a","b"]}', true)],
        ];
    }

    #[DataProvider('requests')]
    public function testRequestMatchesOctanePsr7Client(RoadRunnerRequest $rr): void
    {
        $viaPsr7 = $this->octaneRequest($rr);
        $direct = (new DirectRoadRunnerClient($this->createStub(HttpWorkerInterface::class)))->toIlluminateRequest($rr);

        self::assertSame($viaPsr7->getMethod(), $direct->getMethod());
        self::assertSame($viaPsr7->getUri(), $direct->getUri());
        self::assertSame($viaPsr7->getRequestUri(), $direct->getRequestUri());
        self::assertSame($viaPsr7->getPathInfo(), $direct->getPathInfo());
        self::assertSame($viaPsr7->getSchemeAndHttpHost(), $direct->getSchemeAndHttpHost());
        self::assertSame($viaPsr7->query->all(), $direct->query->all());
        self::assertSame($viaPsr7->request->all(), $direct->request->all());
        self::assertSame($viaPsr7->all(), $direct->all());
        self::assertSame($viaPsr7->cookies->all(), $direct->cookies->all());
        self::assertSame($viaPsr7->getContent(), $direct->getContent());
        self::assertSame($viaPsr7->isJson(), $direct->isJson());
        self::assertSame($viaPsr7->getClientIp(), $direct->getClientIp());
        self::assertSame($this->headers($viaPsr7), $this->headers($direct));
        foreach (['REQUEST_URI', 'QUERY_STRING', 'SERVER_NAME', 'SERVER_PORT', 'REQUEST_METHOD', 'REMOTE_ADDR', 'HTTPS', 'CONTENT_TYPE', 'HTTP_HOST'] as $key) {
            self::assertSame($viaPsr7->server->get($key), $direct->server->get($key), $key);
        }
    }

    public static function responses(): array
    {
        $cookie = Cookie::create('session', 'v1', 0, '/', null, false, true, false, 'lax');

        return [
            'JSON 200' => [new JsonResponse(['data' => [['id' => 'x', 'name' => 'Жж']]]), ''],
            'validation 422 with cookie' => [(new JsonResponse(['error' => 'Validation failed.'], 422))->withCookie($cookie), ''],
            'output buffer is prepended' => [new JsonResponse(['ok' => true]), 'echoed '],
        ];
    }

    #[DataProvider('responses')]
    public function testResponseMatchesOctanePsr7Client(JsonResponse $response, string $outputBuffer): void
    {
        $context = new RequestContext([]);

        $psr7 = new class($this->createStub(WorkerInterface::class), new ServerRequestFactory(), new StreamFactory(), new UploadedFileFactory()) extends PSR7Worker {
            public ?ResponseInterface $sent = null;

            public function respond(ResponseInterface $response): void
            {
                $this->sent = $response;
            }
        };
        (new RoadRunnerClient($psr7))->respond($context, new OctaneResponse(clone $response, $outputBuffer));

        $http = new class($this->createStub(WorkerInterface::class)) implements HttpWorkerInterface {
            public array $sent = [];

            public function __construct(private readonly WorkerInterface $worker)
            {
            }

            public function getWorker(): WorkerInterface
            {
                return $this->worker;
            }

            public function waitRequest(): ?RoadRunnerRequest
            {
                return null;
            }

            public function respond(int $status, string|\Generator $body, array $headers = [], bool $endOfStream = true): void
            {
                $this->sent = [$status, $body, $headers];
            }
        };
        (new DirectRoadRunnerClient($http))->respond($context, new OctaneResponse(clone $response, $outputBuffer));

        self::assertSame($psr7->sent->getStatusCode(), $http->sent[0]);
        self::assertSame((string) $psr7->sent->getBody(), $http->sent[1]);
        self::assertEquals($this->normalize($psr7->sent->getHeaders()), $this->normalize($http->sent[2]));
    }

    private function octaneRequest(RoadRunnerRequest $rr): Request
    {
        $psr7 = new class($this->createStub(WorkerInterface::class), new ServerRequestFactory(), new StreamFactory(), new UploadedFileFactory()) extends PSR7Worker {
            public function map(RoadRunnerRequest $request): \Psr\Http\Message\ServerRequestInterface
            {
                return $this->mapRequest($request, $this->configureServer($request));
            }
        };

        [$request] = (new RoadRunnerClient($psr7))->marshalRequest(new RequestContext(['psr7Request' => $psr7->map($rr)]));

        return $request;
    }

    private function headers(Request $request): array
    {
        $headers = $request->headers->all();
        ksort($headers);

        return $headers;
    }

    private function normalize(array $headers): array
    {
        $result = [];
        foreach ($headers as $name => $values) {
            $result[strtolower((string) $name)] = array_values($values);
        }
        ksort($result);

        return $result;
    }
}
