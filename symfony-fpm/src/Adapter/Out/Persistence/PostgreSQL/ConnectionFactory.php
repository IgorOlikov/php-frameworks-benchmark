<?php

namespace App\Adapter\Out\Persistence\PostgreSQL;

use PDO;

final class ConnectionFactory
{
    public static function create(string $dsn, string $user, string $password): PDO
    {
        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_PERSISTENT => true,
            // One round trip per query instead of Parse/Bind/Execute + DEALLOCATE for native prepares.
            PDO::ATTR_EMULATE_PREPARES => filter_var(getenv('DB_EMULATE_PREPARES') ?: 'true', FILTER_VALIDATE_BOOL),
        ]);
    }
}
