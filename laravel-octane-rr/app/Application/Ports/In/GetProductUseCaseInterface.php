<?php

declare(strict_types=1);

namespace App\Application\Ports\In;

use App\Application\Catalog\DTO\ProductOutput;

interface GetProductUseCaseInterface
{
    public function execute(string $id): ProductOutput;
}
