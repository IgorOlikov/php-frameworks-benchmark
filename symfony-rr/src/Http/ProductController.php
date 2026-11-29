<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\Catalog\DTO\CreateProductInput;
use App\Application\Catalog\UseCase\{CreateProductUseCase, GetProductUseCase, SearchProductsUseCase};
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\{JsonResponse, Request};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Services come in through the constructor, not as action arguments: in a long-running worker the
 * controller is built once, while ArgumentResolver would reflect over service arguments on every request.
 */
final class ProductController
{
    private readonly Assert\Collection $searchConstraint;

    public function __construct(
        private readonly SearchProductsUseCase $search,
        #[Autowire(service: 'app.search_products.native')] private readonly SearchProductsUseCase $nativeSearch,
        private readonly GetProductUseCase $get,
        private readonly CreateProductUseCase $create,
        private readonly ValidatorInterface $validator,
    ) {
        $this->searchConstraint = new Assert\Collection(fields: [
            'q' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 255)]),
            'limit' => new Assert\Optional([new Assert\Type('digit'), new Assert\Range(min: 1, max: 100)]),
        ], allowExtraFields: true);
    }

    #[Route('/up', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/api/v1/products', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        return $this->searchWith($this->search, $request);
    }

    /** Same query, validation and response as search(), but over the native HTTP client instead of the SDK. */
    #[Route('/api/v1/native/products', methods: ['GET'])]
    public function nativeSearch(Request $request): JsonResponse
    {
        return $this->searchWith($this->nativeSearch, $request);
    }

    #[Route('/api/v1/products/{id}', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse(['data' => $this->get->execute($id)]);
    }

    #[Route('/api/v1/products', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $error = $this->validate($data, new Assert\Collection(fields: [
            'sku' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex('/^[A-Za-z0-9][A-Za-z0-9_-]{2,63}$/D')],
            'name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 255)],
            'description' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 5000)]),
            'price_minor' => [new Assert\NotNull(), new Assert\Type('integer'), new Assert\PositiveOrZero()],
            'currency' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex('/^[A-Za-z]{3}$/D')],
            'active' => new Assert\Optional([new Assert\NotNull(), new Assert\Type('bool')]),
        ], allowExtraFields: true));
        if ($error) {
            return $error;
        }
        $product = $this->create->execute(new CreateProductInput($data['sku'], $data['name'], $data['description'] ?? '', $data['price_minor'], $data['currency'], $data['active'] ?? true));
        return new JsonResponse(['data' => $product], 201);
    }

    private function searchWith(SearchProductsUseCase $search, Request $request): JsonResponse
    {
        $params = $request->query->all();
        if ($error = $this->validate($params, $this->searchConstraint)) {
            return $error;
        }
        return new JsonResponse(['data' => $search->execute($params['q'] ?? '', (int) ($params['limit'] ?? 20))]);
    }

    private function validate(array $data, Assert\Collection $constraint): ?JsonResponse
    {
        $errors = [];
        foreach ($this->validator->validate($data, $constraint) as $violation) {
            $errors[trim($violation->getPropertyPath(), '[]')][] = $violation->getMessage();
        }
        return $errors ? new JsonResponse(['error' => 'Validation failed.', 'details' => $errors], 422) : null;
    }
}
