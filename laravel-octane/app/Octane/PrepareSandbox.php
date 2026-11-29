<?php

declare(strict_types=1);

namespace App\Octane;

use Laravel\Octane\Listeners;

/**
 * Runs the Octane "prepare for next request" listeners this API needs as one event listener.
 *
 * Registered one by one, Laravel's event dispatcher resolves every listener class through the
 * container and checks it for ShouldQueue on every request. These listeners are stateless and
 * have no constructor dependencies, so each worker creates them once and reuses them.
 */
final class PrepareSandbox
{
    public const LISTENERS = [
        Listeners\CreateConfigurationSandbox::class,
        Listeners\CreateUrlGeneratorSandbox::class,
        Listeners\GiveNewApplicationInstanceToDatabaseManager::class,
        Listeners\GiveNewApplicationInstanceToHttpKernel::class,
        Listeners\GiveNewApplicationInstanceToLogManager::class,
        Listeners\GiveNewApplicationInstanceToPipelineHub::class,
        Listeners\GiveNewApplicationInstanceToCacheManager::class,
        Listeners\GiveNewApplicationInstanceToRouter::class,
        Listeners\GiveNewApplicationInstanceToValidationFactory::class,
        Listeners\FlushDatabaseRecordModificationState::class,
        Listeners\FlushDatabaseQueryLog::class,
        Listeners\RefreshQueryDurationHandling::class,
        Listeners\FlushArrayCache::class,
        Listeners\FlushLogContext::class,
        Listeners\FlushMonologState::class,
        Listeners\FlushStrCache::class,
        Listeners\FlushTranslatorCache::class,
        // FlushLocaleState is left out: the API never changes the locale, and resetting it fires Carbon's
        // locale listener on every request (~25 us per request, ~7% of the in-process request cost).
        Listeners\GiveNewRequestInstanceToApplication::class,
    ];

    /** @var list<object> */
    private static array $instances = [];

    public function handle(object $event): void
    {
        if (self::$instances === []) {
            foreach (self::LISTENERS as $class) {
                self::$instances[] = new $class();
            }
        }

        foreach (self::$instances as $listener) {
            $listener->handle($event);
        }
    }
}
