<?php

namespace App\Support;

use Illuminate\Support\Number;
use App\Services\Currency\Fiat\FiatCurrencyService;

class Num
{
	public static function abbreviate($number = 0)
	{
		return Number::abbreviate($number, 0, 1);
	}

	public static function currency($number = 0, $in = null)
	{
		$in ??= FiatCurrencyService::CODE;
		if ($in === FiatCurrencyService::CODE) {
			return FiatCurrencyService::SYMBOL.number_format((float) $number, 2, '.', ',');
		}

		return Number::currency($number, $in, 'zh_CN');
	}

	public static function currencyName($in = null)
	{
		return app(FiatCurrencyService::class)->getCurrencyName($in ?? FiatCurrencyService::CODE);
	}

	public static function leadingZero($number = 0, $length = 11)
	{
		return str_pad($number, $length, '0', STR_PAD_LEFT);
	}
}
