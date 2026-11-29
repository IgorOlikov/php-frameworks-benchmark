<?php

declare(strict_types=1);

namespace App\Application\Ports\In;

use App\Application\Catalog\DTO\CreateProductInput;
use App\Application\Catalog\DTO\ProductOutput;

interface CreateProductUseCaseInterface
{
    public function execute(CreateProductInput $input): ProductOutput;
}
