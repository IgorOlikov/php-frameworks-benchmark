<?php

namespace Tests\Feature;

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
}
