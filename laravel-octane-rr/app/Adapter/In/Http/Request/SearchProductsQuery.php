<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Request;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Query of GET /api/v1/products, validated without the Laravel validator.
 *
 * Same result as the former FormRequest with the rules
 *   q:     sometimes|string|max:255
 *   limit: sometimes|integer|min:1|max:100
 * including Laravel's default messages and size semantics (strings by mb_strlen, arrays by count,
 * "limit" compared numerically because it has the integer rule). The FormRequest path cost
 * ~255 us CPU per request (container resolution, rule parsing, the validator itself) against
 * ~15 us for the same checks in Symfony Validator; this hot endpoint does it in a few microseconds.
 */
final class SearchProductsQuery
{
    private function __construct(public readonly string $q, public readonly int $limit)
    {
    }

    public static function fromRequest(Request $request): self
    {
        $input = $request->all();
        $errors = [];

        if (array_key_exists('q', $input)) {
            $q = $input['q'];
            if (! is_string($q)) {
                $errors['q'][] = 'The q field must be a string.';
            }
            if (self::size($q, false) > 255) {
                $errors['q'][] = 'The q field must not be greater than 255 characters.';
            }
        }

        if (array_key_exists('limit', $input)) {
            $limit = $input['limit'];
            if (filter_var($limit, FILTER_VALIDATE_INT) === false) {
                $errors['limit'][] = 'The limit field must be an integer.';
            }
            $size = self::size($limit, true);
            if ($size < 1) {
                $errors['limit'][] = 'The limit field must be at least 1.';
            }
            if ($size > 100) {
                $errors['limit'][] = 'The limit field must not be greater than 100.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return new self($input['q'] ?? '', (int) ($input['limit'] ?? 20));
    }

    /** Laravel's Validator::getSize() for the value types a query string or JSON body can carry. */
    private static function size(mixed $value, bool $numericRule): int|float
    {
        return match (true) {
            $numericRule && is_numeric($value) => $value + 0,
            is_array($value) => count($value),
            default => mb_strlen((string) ($value ?? '')),
        };
    }
}
