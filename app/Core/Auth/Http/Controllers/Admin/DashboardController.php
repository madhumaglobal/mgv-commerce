<?php

namespace App\Core\Auth\Http\Controllers\Admin;

use App\Core\Admin\Services\DashboardMetrics;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardMetrics $metrics): View
    {
        return view('admin.dashboard.index', [
            'user' => $request->user('web'),
            'metrics' => $metrics->all(),
            'breadcrumbs' => [
                ['label' => 'Dashboard'],
            ],
        ]);
    }
}
