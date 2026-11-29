<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\ExceptionHandler;

use App\Domain\Catalog\Exception\ProductNotFoundException;
use DomainException;
use Hyperf\ExceptionHandler\ExceptionHandler;
use Hyperf\HttpMessage\Stream\SwooleStream;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Throwable;

final class DomainExceptionHandler extends ExceptionHandler
{
    public function handle(Throwable $throwable, ResponseInterface $response): ResponseInterface
    {
        $status = $throwable instanceof ProductNotFoundException ? 404 : 422;
        $body = json_encode(['error' => $throwable->getMessage()], JSON_UNESCAPED_UNICODE);
        $this->stopPropagation();

        return $response
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withStatus($status)
            ->withBody(new SwooleStream($body));
    }

    public function isValid(Throwable $throwable): bool
    {
        return $throwable instanceof DomainException || $throwable instanceof InvalidArgumentException;
    }
}
