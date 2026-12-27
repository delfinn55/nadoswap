<?php

declare(strict_types=1);

namespace App\Nadoswap\Exceptions;

use Throwable;

class SnapshotReadException extends NadoswapException
{
    public function __construct(
        public readonly string $snapshotId,
        public readonly string $filePath,
        string $reason,
        ?Throwable $previous = null,
    ) {
        parent::__construct(
            sprintf('Не удалось прочитать файл "%s" в снимке "%s": %s', $filePath, $snapshotId, $reason),
            0,
            $previous,
        );
    }
}
