<?php

namespace NimbusSage\LibrenmsRrdOps\Orphans;

final class PurgeConfirmation
{
    public const WORD = 'PURGE';

    public static function isConfirmed(string $input): bool
    {
        return strtoupper(trim($input)) === self::WORD;
    }
}
