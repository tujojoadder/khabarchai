<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FinancialReportService;

class DashboardController extends Controller
{
    public function index(FinancialReportService $reports)
    {
        return view('admin.dashboard', [
            'metrics' => $reports->metrics(),
            'stats' => \Illuminate\Support\Facades\DB::table('platform_statistics')->where('id', 1)->first(),
            'supportCounts' => \App\Models\SupportRequest::selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'daily' => $reports->daily(today()->subDays(6)->toDateString(), today()->toDateString())->get(),
        ]);
    }
}
