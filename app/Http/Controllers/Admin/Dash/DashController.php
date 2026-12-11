<?php

namespace App\Http\Controllers\Admin\Dash;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboard;
use Illuminate\Http\Request;

class DashController extends Controller
{
    public function dashboard(Request $request, AdminDashboard $dashboard)
    {
        $days = $request->integer('days') === 30 ? 30 : 7;

        return view('admin::dash.index', [
            'days' => $days,
            'metrics' => $dashboard->metrics($days, $request->user()->can('admin.finance.view')),
        ]);
    }
}
