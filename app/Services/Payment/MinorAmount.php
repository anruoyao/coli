<?php

namespace App\Services\Payment;

use InvalidArgumentException;

final class MinorAmount
{
    public const WALLET_MAX = 9_999_999_999;

    public static function decimal(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }

    public static function parse(string $amount): int
    {
        if (! preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/D', $amount, $parts)) {
            throw new InvalidArgumentException('Invalid two-decimal payment amount.');
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }
}
