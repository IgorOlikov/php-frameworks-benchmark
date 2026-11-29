<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Adapter;

use Hyperf\Testing\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * SearchProductsQuery replaces a FormRequest; these are the responses hyperf/validation produced for the
 * same rules (q: sometimes|string|max:255, limit: sometimes|integer|min:1|max:100).
 *
 * @internal
 * @coversNothing
 */
final class SearchProductsQueryTest extends TestCase
{
    #[DataProvider('invalidQueries')]
    public function testInvalidQueryMatchesHyperfValidatorMessages(array $query, array $details): void
    {
        $this->get('/api/v1/products', $query)
            ->assertStatus(422)
            ->assertExactJson(['error' => 'Validation failed.', 'details' => $details]);
    }

    public static function invalidQueries(): array
    {
        return [
            'limit below min' => [['limit' => '0'], ['limit' => ['The limit must be at least 1.']]],
            'limit above max' => [['limit' => '101'], ['limit' => ['The limit may not be greater than 100.']]],
            'limit not integer' => [['limit' => 'abc'], ['limit' => ['The limit must be an integer.']]],
            'limit decimal' => [['limit' => '1.5'], ['limit' => ['The limit must be an integer.']]],
            'limit array' => [['limit' => ['1']], ['limit' => ['The limit must be an integer.']]],
            'q array' => [['q' => ['x']], ['q' => ['The q must be a string.']]],
            'q too long (multibyte)' => [['q' => str_repeat('ж', 256)], ['q' => ['The q may not be greater than 255 characters.']]],
            'both invalid' => [['q' => ['x'], 'limit' => '0'], ['q' => ['The q must be a string.'], 'limit' => ['The limit must be at least 1.']]],
        ];
    }
}
