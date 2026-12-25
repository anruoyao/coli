<?php

namespace App\Services\Currency\Fiat;

use App\Models\Currency;
use Illuminate\Support\Facades\Cache;

class FiatCurrencyService
{
    public const CODE = 'CNY';

    public const NAME = '人民币';

    public const SYMBOL = '¥';

    public function getPairedCurrencies(): \Illuminate\Support\Collection
    {
        return collect([['key' => self::CODE, 'value' => self::NAME]]);
    }

    public function getCurrencyName(string $code): string
    {
        return $this->getCurrencyData($code)['name'];
    }

    public function getCurrencyData(string $code): array
    {
        if ($code === self::CODE) {
            return ['alpha_3_code' => self::CODE, 'name' => self::NAME, 'symbol' => self::SYMBOL, 'symbol_native' => self::SYMBOL];
        }

        // Historical amounts must keep their actual denomination, even if a currency was removed from the catalog.
        return Cache::rememberForever('world_currencies', fn () => Currency::all())
            ->firstWhere('alpha_3_code', $code)?->toArray()
            ?? ['alpha_3_code' => $code, 'name' => $code, 'symbol' => $code, 'symbol_native' => $code];
    }
}
