<?php

declare(strict_types=1);

namespace App\Octane\RoadRunner;

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Laminas\Diactoros\Uri;
use Laravel\Octane\Contracts\StoppableClient;
use Laravel\Octane\Octane;
use Laravel\Octane\OctaneResponse;
use Laravel\Octane\RequestContext;
use Spiral\RoadRunner\Http\GlobalState;
use Spiral\RoadRunner\Http\HttpWorkerInterface;
use Spiral\RoadRunner\Http\Request as RoadRunnerRequest;
use Spiral\RoadRunner\WorkerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Octane client for RoadRunner without PSR-7.
 *
 * Octane's RoadRunnerClient turns every request into a Diactoros PSR-7 request and then into an
 * HttpFoundation request (symfony/psr-http-message-bridge), and every response back into PSR-7.
 * This client builds the same HttpFoundation request straight from RoadRunner's request (the server
 * variables, URI parts, headers, query, cookies, body and uploads are mapped exactly as PSR7Worker +
 * HttpFoundationFactory do) and answers with HttpWorker::respond(). Used by bin/roadrunner-worker.
 */
final class DirectRoadRunnerClient implements StoppableClient
{
    public function __construct(private readonly HttpWorkerInterface $worker)
    {
    }

    public function waitRequest(): ?RoadRunnerRequest
    {
        return $this->worker->waitRequest();
    }

    public function marshalRequest(RequestContext $context): array
    {
        return [$this->toIlluminateRequest($context->roadRunnerRequest), $context];
    }

    public function toIlluminateRequest(RoadRunnerRequest $rr): Request
    {
        // PSR7Worker::configureServer(): the worker's cached $_SERVER enriched with the request.
        $server = GlobalState::enrichServerVars($rr);
        $_SERVER = $server;

        // HttpFoundationFactory::createRequest(): URI parts override the server variables. The URI is
        // normalized by the same Diactoros Uri class the PSR-7 path uses (e.g. "q[]" becomes "q%5B%5D").
        $uri = new Uri($rr->uri);
        $server['SERVER_NAME'] = $uri->getHost();
        $server['SERVER_PORT'] = $uri->getPort() ?: ($uri->getScheme() === 'https' ? 443 : 80);
        $server['REQUEST_URI'] = $uri->getPath();
        $server['QUERY_STRING'] = $uri->getQuery();
        if ($server['QUERY_STRING'] !== '') {
            $server['REQUEST_URI'] .= '?' . $server['QUERY_STRING'];
        }
        if ($uri->getScheme() === 'https') {
            $server['HTTPS'] = 'on';
        }
        $server['REQUEST_METHOD'] = $rr->method;

        $request = new SymfonyRequest(
            $rr->query,
            $rr->parsed ? ($rr->getParsedBody() ?? []) : [],
            $rr->attributes,
            $rr->cookies,
            self::wrapUploads($rr->uploads),
            $server,
            $rr->body,
        );
        $request->headers->add($rr->headers);

        return Request::createFromBase($request);
    }

    public function respond(RequestContext $context, OctaneResponse $octaneResponse): void
    {
        $response = $octaneResponse->response;

        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            // Buffered: this API never streams. RoadRunnerClient streams generator callbacks.
            ob_start();
            $response->sendContent();
            $content = (string) ob_get_clean();
        } else {
            $content = (string) $response->getContent();
        }

        if ($octaneResponse->outputBuffer && ! $response instanceof StreamedResponse && ! $response instanceof BinaryFileResponse) {
            $content = $octaneResponse->outputBuffer . $content;
        }

        $headers = $response->headers->allPreserveCaseWithoutCookies();
        foreach ($response->headers->getCookies() as $cookie) {
            $headers['Set-Cookie'][] = (string) $cookie;
        }

        $this->worker->respond($response->getStatusCode(), $content, array_map(
            static fn (array $values): array => array_map('strval', $values),
            $headers,
        ));
    }

    public function error(Throwable $e, Application $app, Request $request, RequestContext $context): void
    {
        $this->worker->getWorker()->error(Octane::formatExceptionForClient($e, $app->make('config')->get('app.debug')));
    }

    public function stop(): void
    {
        $this->worker->getWorker()->stop();
    }

    public function getWorker(): WorkerInterface
    {
        return $this->worker->getWorker();
    }

    private static function wrapUploads(array $files): array
    {
        $result = [];
        foreach ($files as $index => $file) {
            $result[$index] = isset($file['name'])
                ? new UploadedFile($file['tmpName'] ?? '', $file['name'], $file['mime'] ?? null, $file['error'] ?? \UPLOAD_ERR_OK, true)
                : self::wrapUploads($file);
        }

        return $result;
    }
}
