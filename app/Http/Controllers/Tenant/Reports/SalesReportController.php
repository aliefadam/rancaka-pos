<?php

namespace App\Http\Controllers\Tenant\Reports;

use App\Enums\PaymentMethod;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\ReportOutletScopeService;
use App\Services\ReportPeriodService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class SalesReportController extends Controller
{
    public function index(Request $request, ReportOutletScopeService $outletScopes, ReportPeriodService $periods): Response
    {
        Carbon::setLocale('id');
        $outletScope = $outletScopes->resolve($request->user(), $request->string('scope')->toString());
        $filters = $periods->resolveFilters($request);
        $filters['scope'] = $outletScope['value'];
        [$start, $end, $periodLabel, $granularity] = $periods->periodRange($filters);

        $transactions = Transaction::query()
            ->whereIn('tenant_id', $outletScope['tenant_ids'])
            ->where('status', TransactionStatus::Completed)
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->get(['id', 'total', 'payment_method', 'created_at']);

        $revenue = (int) $transactions->sum('total');
        $count = $transactions->count();
        $paymentMethods = collect(PaymentMethod::cases())->map(function (PaymentMethod $method) use ($transactions) {
            $matching = $transactions->where('payment_method', $method);

            return [
                'method' => $method->value,
                'label' => match ($method) {
                    PaymentMethod::Cash => 'Tunai',
                    PaymentMethod::Qris => 'QRIS',
                    PaymentMethod::Online => 'Transfer',
                    PaymentMethod::Credit => 'Penjualan bon',
                },
                'transactions' => $matching->count(),
                'revenue' => (int) $matching->sum('total'),
            ];
        })->values();

        $topProducts = TransactionItem::query()
            ->selectRaw('transaction_items.product_name as name, SUM(transaction_items.quantity) as sold, SUM(transaction_items.subtotal) as revenue')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereIn('transactions.tenant_id', $outletScope['tenant_ids'])
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->where('transactions.created_at', '>=', $start)
            ->where('transactions.created_at', '<', $end)
            ->groupBy('transaction_items.product_name')
            ->orderByDesc('sold')
            ->limit(5)
            ->get()
            ->map(fn ($item) => ['name' => $item->name, 'sold' => (int) $item->sold, 'revenue' => (int) $item->revenue]);

        // ponytail: Only periods with sales appear; add empty buckets when a continuous timeline is needed.
        $chart = $transactions->groupBy(fn ($transaction) => match ($granularity) {
            'hourly' => $transaction->created_at->format('H'),
            'monthly' => $transaction->created_at->format('Y-m'),
            default => $transaction->created_at->toDateString(),
        })->map(fn ($group, $key) => [
            'key' => (string) $key,
            'label' => $granularity === 'hourly' ? $key.':00' : ($granularity === 'monthly' ? Carbon::parse($key.'-01')->translatedFormat('M Y') : Carbon::parse($key)->translatedFormat('d M Y')),
            'revenue' => (int) $group->sum('total'),
            'transactions' => $group->count(),
        ])->sortKeys()->values();

        return Inertia::render('Tenant/Reports/Sales/Index', [
            'filters' => $filters,
            'outletScope' => $outletScope,
            'periodLabel' => $periodLabel,
            'granularity' => $granularity,
            'summary' => ['revenue' => $revenue, 'transactionCount' => $count, 'average' => $count ? round($revenue / $count) : 0],
            'topProducts' => $topProducts,
            'paymentMethods' => $paymentMethods,
            'chart' => $chart,
        ]);
    }
}
