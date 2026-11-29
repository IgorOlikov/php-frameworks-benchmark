<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Request;

use Hyperf\HttpServer\Contract\RequestInterface;
use Hyperf\Validation\ValidationException;

/**
 * Query of GET /api/v1/products, validated without hyperf/validation.
 *
 * Same result as the former FormRequest with the rules
 *   q:     sometimes|string|max:255
 *   limit: sometimes|integer|min:1|max:100
 * including hyperf/validation's messages and semantics: an empty or whitespace-only string is not
 * validated at all, strings are sized by mb_strlen, arrays by count, and "limit" is compared
 * numerically because it has the integer rule. The validator path (ValidationMiddleware, FormRequest,
 * rule parsing) cost ~75 us CPU per request on this hot endpoint; these checks cost a few microseconds.
 */
final class SearchProductsQuery
{
    private function __construct(public readonly string $q, public readonly int $limit)
    {
    }

    public static function fromRequest(RequestInterface $request): self
    {
        $input = $request->all();
        $errors = [];

        if (self::isValidatable($input, 'q')) {
            $q = $input['q'];
            if (! is_string($q)) {
                $errors['q'][] = 'The q must be a string.';
            }
            if (self::size($q, false) > 255) {
                $errors['q'][] = 'The q may not be greater than 255 characters.';
            }
        }

        if (self::isValidatable($input, 'limit')) {
            $limit = $input['limit'];
            if (filter_var($limit, FILTER_VALIDATE_INT) === false) {
                $errors['limit'][] = 'The limit must be an integer.';
            }
            $size = self::size($limit, true);
            if ($size < 1) {
                $errors['limit'][] = 'The limit must be at least 1.';
            }
            if ($size > 100) {
                $errors['limit'][] = 'The limit may not be greater than 100.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return new self((string) ($input['q'] ?? ''), (int) ($input['limit'] ?? 20));
    }

    /** "sometimes" plus Validator::presentOrRuleIsImplicit(): absent and blank strings are skipped. */
    private static function isValidatable(array $input, string $key): bool
    {
        if (! array_key_exists($key, $input)) {
            return false;
        }

        return ! (is_string($input[$key]) && trim($input[$key]) === '');
    }

    /** Validator::getSize() for the value types a query string or JSON body can carry. */
    private static function size(mixed $value, bool $numericRule): int|float
    {
        return match (true) {
            $numericRule && is_numeric($value) => $value + 0,
            is_array($value) => count($value),
            default => mb_strlen((string) $value),
        };
    }
}
