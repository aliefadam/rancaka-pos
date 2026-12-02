<?php

namespace App\Http\Controllers\Tenant\Reports;

use App\Http\Controllers\Controller;
use App\Services\ReportOutletScopeService;
use App\Services\ReportPeriodService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportPdfController extends Controller
{
    public function financial(Request $request, FinancialReportController $report, ReportOutletScopeService $outletScopes, ReportPeriodService $periods): Response
    {
        return $this->download($request, $report->reportData($request, $outletScopes, $periods), 'financial', 'laporan-untung-rugi.pdf');
    }

    public function sales(Request $request, SalesReportController $report, ReportOutletScopeService $outletScopes, ReportPeriodService $periods): Response
    {
        return $this->download($request, $report->reportData($request, $outletScopes, $periods), 'sales', 'laporan-penjualan.pdf');
    }

    private function download(Request $request, array $props, string $view, string $filename): Response
    {
        return Pdf::loadView('reports.'.$view, [
            'store' => $request->user()->tenant->name,
            'props' => $props,
        ])->setOption('isFontSubsettingEnabled', true)->download($filename);
    }
}
