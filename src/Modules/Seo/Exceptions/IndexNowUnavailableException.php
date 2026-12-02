<?php

namespace Zuber\Kit\Modules\Seo\Exceptions;

use RuntimeException;
use Throwable;

/**
 * IndexNow не принял адреса: нет ключа, сети, файл ключа не открывается или адреса не с этого сайта.
 */
final class IndexNowUnavailableException extends RuntimeException
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self(__('IndexNow не принял адреса: :reason', ['reason' => $reason]), 0, $previous);
    }
}
