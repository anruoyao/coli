<?php

namespace App\Http\Controllers\Admin\Cache;

use App\Services\Admin\AdminAudit;
use App\Support\Views\Flash;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;

class CacheController extends Controller
{
    public function reset()
    {
        AdminAudit::record('system', 'cache_reset_requested');
        defer(function () {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');
            Artisan::call('optimize:clear');

            if (app()->isProduction()) {
                Artisan::call('optimize');
            }
        });

        return back()->with('flashMessage', (new Flash(content: __('admin/flash.cache.reset')))->get());
    }
}
