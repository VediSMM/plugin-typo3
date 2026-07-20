<?php

declare(strict_types=1);

namespace VediSMM\Typo3\Domain;

final class Idempotency
{
    public static function forAction(string $installId, string $table, int|string $uid, int|string $version, string $action): string
    {
        $parts = array_map(
            static fn (int|string $part): string => preg_replace('/[^A-Za-z0-9._:-]/', '-', (string) $part) ?: 'unknown',
            [$installId, $table, $uid, $version, $action],
        );

        return 'cms:' . implode(':', $parts);
    }
}
