<?php

declare(strict_types=1);

namespace App\Adapter\Out\Search\OpenSearch\Native;

use RuntimeException;

/** A kept-alive connection was closed by the server before the request got any response; safe to resend. */
final class StaleConnectionException extends RuntimeException
{
}
