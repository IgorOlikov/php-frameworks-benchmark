<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CatalogValidationTest extends TestCase
{
    public function testInvalidLimitReturnsCatalogError(): void
    {
        $this->getJson('/api/v1/products?limit=101')
            ->assertUnprocessable()
            ->assertJsonPath('error', 'Validation failed.')
            ->assertJsonStructure(['details' => ['limit']]);
    }

    /**
     * SearchProductsQuery replaces a FormRequest; these are the messages Laravel's validator produced
     * for the same rules (q: sometimes|string|max:255, limit: sometimes|integer|min:1|max:100).
     */
    #[DataProvider('invalidSearchQueries')]
    public function testInvalidSearchQueryMatchesLaravelValidatorMessages(string $query, array $details): void
    {
        $this->getJson('/api/v1/products?'.$query)
            ->assertUnprocessable()
            ->assertExactJson(['error' => 'Validation failed.', 'details' => $details]);
    }

    public static function invalidSearchQueries(): array
    {
        return [
            'limit below min' => ['limit=0', ['limit' => ['The limit field must be at least 1.']]],
            'limit above max' => ['limit=101', ['limit' => ['The limit field must not be greater than 100.']]],
            'limit not integer' => ['limit=abc', ['limit' => ['The limit field must be an integer.']]],
            'limit decimal' => ['limit=1.5', ['limit' => ['The limit field must be an integer.']]],
            'limit empty' => ['limit=', ['limit' => ['The limit field must be an integer.', 'The limit field must be at least 1.']]],
            'q empty' => ['q=', ['q' => ['The q field must be a string.']]],
            'q array' => ['q[]=x', ['q' => ['The q field must be a string.']]],
            'q too long (multibyte)' => ['q='.str_repeat('%D0%B6', 256), ['q' => ['The q field must not be greater than 255 characters.']]],
            'both invalid' => ['q[]=x&limit=abc', ['q' => ['The q field must be a string.'], 'limit' => ['The limit field must be an integer.']]],
        ];
    }
}
