<?php

namespace App\Http\Controllers\Admin\Currency;

use App\Models\Currency;
use App\Http\Controllers\Controller;
use App\Services\Currency\Fiat\FiatCurrencyService;

class CurrencyController extends Controller
{
    public function index()
    {
        $currencies = Currency::where('alpha_3_code', FiatCurrencyService::CODE)->paginate(10);

        return view('admin::currencies.index.index', [
            'currencies' => $currencies
        ]);
    }

    public function show(int $currencyId)
    {
        $currencyData = Currency::where('alpha_3_code', FiatCurrencyService::CODE)->findOrFail($currencyId);

        return view('admin::currencies.show.index', [
            'currencyData' => $currencyData
        ]);
    }
}
