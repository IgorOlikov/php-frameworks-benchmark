<?php

declare(strict_types=1);

namespace App\Adapter\In\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

final class CreateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['bail', 'required', 'string', 'max:64', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]{2,63}$/'],
            'name' => ['bail', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'string', 'max:5000'],
            'price_minor' => ['bail', 'required', 'integer', 'min:0'],
            'currency' => ['bail', 'required', 'string', 'size:3', 'regex:/^[A-Za-z]{3}$/'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
