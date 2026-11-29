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

final class ProductController
{
    #[Route('/up', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/api/v1/products', methods: ['GET'])]
    public function search(Request $request, SearchProductsUseCase $search, ValidatorInterface $validator): JsonResponse
    {
        $params = $request->query->all();
        $error = $this->validate($validator, $params, [
            'q' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 255)]),
            'limit' => new Assert\Optional([new Assert\Type('digit'), new Assert\Range(min: 1, max: 100)]),
        ]);
        if ($error) {
            return $error;
        }
        return new JsonResponse(['data' => $search->execute($params['q'] ?? '', (int) ($params['limit'] ?? 20))]);
    }

    /** Same query, validation and response as search(), but over the native HTTP client instead of the SDK. */
    #[Route('/api/v1/native/products', methods: ['GET'])]
    public function nativeSearch(
        Request $request,
        #[Autowire(service: 'app.search_products.native')] SearchProductsUseCase $search,
        ValidatorInterface $validator,
    ): JsonResponse {
        return $this->search($request, $search, $validator);
    }

    #[Route('/api/v1/products/{id}', methods: ['GET'])]
    public function show(string $id, GetProductUseCase $get): JsonResponse
    {
        return new JsonResponse(['data' => $get->execute($id)]);
    }

    #[Route('/api/v1/products', methods: ['POST'])]
    public function create(Request $request, CreateProductUseCase $create, ValidatorInterface $validator): JsonResponse
    {
        $data = $request->toArray();
        $error = $this->validate($validator, $data, [
            'sku' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex('/^[A-Za-z0-9][A-Za-z0-9_-]{2,63}$/D')],
            'name' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 255)],
            'description' => new Assert\Optional([new Assert\Type('string'), new Assert\Length(max: 5000)]),
            'price_minor' => [new Assert\NotNull(), new Assert\Type('integer'), new Assert\PositiveOrZero()],
            'currency' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Regex('/^[A-Za-z]{3}$/D')],
            'active' => new Assert\Optional([new Assert\NotNull(), new Assert\Type('bool')]),
        ]);
        if ($error) {
            return $error;
        }
        $product = $create->execute(new CreateProductInput($data['sku'], $data['name'], $data['description'] ?? '', $data['price_minor'], $data['currency'], $data['active'] ?? true));
        return new JsonResponse(['data' => $product], 201);
    }

    private function validate(ValidatorInterface $validator, array $data, array $fields): ?JsonResponse
    {
        $errors = [];
        foreach ($validator->validate($data, new Assert\Collection(fields: $fields, allowExtraFields: true)) as $violation) {
            $errors[trim($violation->getPropertyPath(), '[]')][] = $violation->getMessage();
        }
        return $errors ? new JsonResponse(['error' => 'Validation failed.', 'details' => $errors], 422) : null;
    }
}
