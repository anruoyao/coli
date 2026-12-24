<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

final class ForbiddenWordIndexUnavailableException extends RuntimeException
{
    public function __construct(string $message = 'The forbidden-word index is unavailable.', ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
