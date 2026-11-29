<?php

namespace App\Http;

use App\Domain\Catalog\Exception\ProductNotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

#[AsEventListener]
final class DomainErrors
{
    public function __invoke(ExceptionEvent $event): void
    {
        $error = $event->getThrowable();
        if ($error instanceof ProductNotFoundException || $error instanceof \InvalidArgumentException) {
            $event->setResponse(new JsonResponse(['error' => $error->getMessage()], $error instanceof ProductNotFoundException ? 404 : 422));
        }
    }
}
