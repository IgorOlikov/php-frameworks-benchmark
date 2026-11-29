<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

use Hyperf\Contract\ConfigInterface;
use Psr\Container\ContainerInterface;

/** Builds the native adapter over a per-worker pool of keep-alive connections (config/autoload/opensearch.php). */
final class NativeOpenSearchProductSearchFactory
{
    public function __invoke(ContainerInterface $container): NativeOpenSearchProductSearch
    {
        $settings = $container->get(ConfigInterface::class)->get('opensearch');
        $pool = new NativeHttpClientPool(
            static fn (): NativeHttpClient => new NativeHttpClient(
                $settings['host'],
                (float) $settings['connect_timeout'],
                (float) $settings['timeout'],
            ),
            max(1, (int) $settings['coroutine_concurrency']),
            (float) $settings['pool_wait_timeout'],
        );

        return new NativeOpenSearchProductSearch($pool, $settings['index'], (bool) $settings['refresh']);
    }
}
