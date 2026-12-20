<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Business\Settings;

use App\Http\Controllers\Controller;

class SettingsController extends Controller
{
    public function index()
    {
        abort_unless(config('features.business_accounts.enabled'), 404);
        $account = me()->businessAccount()->first();
        if (! $account) {
            return redirect()->route('business.settings.edit');
        }

        return view('business::settings.index', [
            'accountData' => $account
        ]);
    }

    public function edit()
    {
        abort_unless(config('features.business_accounts.enabled'), 404);
        return view('business::settings.edit');
    }
}
