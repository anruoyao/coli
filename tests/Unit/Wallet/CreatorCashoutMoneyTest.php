<?php

namespace Tests\Unit\Wallet;

use App\Services\Wallet\CreatorCashoutService;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CreatorCashoutMoneyTest extends TestCase
{
    #[DataProvider('validAmounts')]
    public function test_it_converts_cny_yuan_to_exact_minor_units(string $amount, int $expected): void
    {
        self::assertSame($expected, CreatorCashoutService::toMinor($amount));
        self::assertSame($amount === '1' ? '1.00' : number_format($expected / 100, 2, '.', ''), CreatorCashoutService::fromMinor($expected));
    }

    #[DataProvider('invalidAmounts')]
    public function test_it_rejects_invalid_or_ambiguous_money_values(string $amount): void
    {
        $this->expectException(DomainException::class);
        CreatorCashoutService::toMinor($amount);
    }

    public static function validAmounts(): array
    {
        return [
            'integer yuan' => ['1', 100],
            'one fen' => ['0.01', 1],
            'one yuan and five fen' => ['1.5', 150],
            'two decimals' => ['123.45', 12345],
        ];
    }

    public static function invalidAmounts(): array
    {
        return [
            'negative' => ['-1.00'],
            'three decimals' => ['1.001'],
            'scientific notation' => ['1e2'],
            'leading zero' => ['01.00'],
            'empty' => [''],
        ];
    }
}
