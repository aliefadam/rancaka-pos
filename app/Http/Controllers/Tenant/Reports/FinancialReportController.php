<?php

namespace App\Http\Controllers\Tenant\Reports;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Product;
use App\Models\SupplierPayment;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\ReportOutletScopeService;
use App\Services\ReportPeriodService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class FinancialReportController extends Controller
{
    public function index(Request $request, ReportOutletScopeService $outletScopes, ReportPeriodService $periods): Response
    {
        return Inertia::render('Tenant/Reports/Financial/Index', $this->reportData($request, $outletScopes, $periods));
    }

    public function reportData(Request $request, ReportOutletScopeService $outletScopes, ReportPeriodService $periods): array
    {
        Carbon::setLocale('id');

        $outletScope = $outletScopes->resolve($request->user(), $request->string('scope')->toString());
        $tenantIds = $outletScope['tenant_ids'];
        $filters = $periods->resolveFilters($request);
        $filters['scope'] = $outletScope['value'];
        [$periodStart, $periodEnd, $periodLabel, $granularity] = $periods->periodRange($filters);
        [$previousStart, $previousEnd] = $this->previousPeriodRange($filters['period'], $periodStart, $periodEnd);

        $transactions = Transaction::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('status', TransactionStatus::Completed)
            ->where('created_at', '>=', $periodStart)
            ->where('created_at', '<', $periodEnd)
            ->withSum('items as cost_of_goods_sold', 'total_cost_snapshot')
            ->get(['id', 'total', 'created_at']);

        $expenses = Expense::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('expense_date', '>=', $periodStart->toDateString())
            ->where('expense_date', '<', $periodEnd->toDateString())
            ->get(['amount', 'expense_date', 'created_at']);

        $supplierPayments = SupplierPayment::query()
            ->whereIn('tenant_id', $tenantIds)->where('status', 'valid')
            ->where('payment_date', '>=', $periodStart->toDateString())
            ->where('payment_date', '<', $periodEnd->toDateString())
            ->get(['amount', 'payment_date', 'created_at']);

        $revenue = (int) $transactions->sum('total');
        $operatingExpenseTotal = (int) $expenses->sum('amount');
        $supplierPaymentTotal = (int) $supplierPayments->sum('amount');
        $costOfGoodsSold = (int) $transactions->sum('cost_of_goods_sold');
        $netProfit = $revenue - $costOfGoodsSold - $operatingExpenseTotal;
        $previousSummary = $this->summaryForRange($tenantIds, $previousStart, $previousEnd);
        $breakdown = $this->buildBreakdown($periodStart, $periodEnd, $granularity, $transactions, $expenses, $supplierPayments);

        $salesByProduct = TransactionItem::query()
            ->selectRaw('transaction_items.product_id, SUM(transaction_items.quantity) as sold, SUM(transaction_items.subtotal) as revenue')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereIn('transactions.tenant_id', $tenantIds)
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->where('transactions.created_at', '>=', $periodStart)
            ->where('transactions.created_at', '<', $periodEnd)
            ->whereNotNull('transaction_items.product_id')
            ->groupBy('transaction_items.product_id')
            ->get()
            ->keyBy('product_id');

        $productPerformance = Product::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->get(['id', 'name'])
            ->map(function (Product $product) use ($salesByProduct): array {
                $sale = $salesByProduct->get($product->id);

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sold' => (int) ($sale?->sold ?? 0),
                    'revenue' => (int) ($sale?->revenue ?? 0),
                    'formattedRevenue' => $this->formatRupiah((int) ($sale?->revenue ?? 0)),
                ];
            });

        $priceOptionSales = TransactionItem::query()
            ->selectRaw('transaction_items.product_name, transaction_items.price_option_name, transaction_items.unit_price, SUM(transaction_items.quantity) as sold, SUM(transaction_items.subtotal) as revenue')
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereIn('transactions.tenant_id', $tenantIds)
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->where('transactions.created_at', '>=', $periodStart)
            ->where('transactions.created_at', '<', $periodEnd)
            ->groupBy('transaction_items.product_name', 'transaction_items.price_option_name', 'transaction_items.unit_price')
            ->orderByDesc('sold')
            ->get()
            ->map(fn (TransactionItem $item) => [
                'product_name' => $item->product_name,
                'price_option_name' => $item->price_option_name ?: 'Harga utama',
                'unit_price' => (int) $item->unit_price,
                'sold' => (int) $item->sold,
                'revenue' => (int) $item->revenue,
            ]);

        return [
            'filters' => $filters,
            'outletScope' => $outletScope,
            'periodLabel' => $periodLabel,
            'summary' => [
                'revenue' => $this->formatRupiah($revenue),
                'revenueValue' => $revenue,
                'expenses' => $this->formatRupiah($operatingExpenseTotal),
                'expensesValue' => $operatingExpenseTotal,
                'operatingExpenses' => $this->formatRupiah($operatingExpenseTotal),
                'operatingExpensesValue' => $operatingExpenseTotal,
                'supplierPayments' => $this->formatRupiah($supplierPaymentTotal),
                'supplierPaymentsValue' => $supplierPaymentTotal,
                'costOfGoodsSold' => $this->formatRupiah($costOfGoodsSold),
                'costOfGoodsSoldValue' => $costOfGoodsSold,
                'grossProfit' => $this->formatRupiah($revenue - $costOfGoodsSold),
                'netProfit' => $this->formatRupiah($netProfit),
                'netProfitValue' => $netProfit,
                'transactionCount' => $transactions->count(),
            ],
            'comparison' => [
                'label' => $this->previousPeriodLabel($filters['period']),
                'revenue' => $this->comparison($revenue, $previousSummary['revenue']),
                'costOfGoodsSold' => $this->comparison($costOfGoodsSold, $previousSummary['costOfGoodsSold']),
                'expenses' => $this->comparison($operatingExpenseTotal, $previousSummary['expenses']),
                'netProfit' => $this->comparison($netProfit, $previousSummary['netProfit']),
            ],
            'chart' => $breakdown,
            'chartMeta' => $this->chartMeta($granularity, $periodLabel),
            'topProducts' => $productPerformance
                ->filter(fn (array $product) => $product['sold'] > 0)
                ->sortByDesc(fn (array $product) => [$product['sold'], $product['revenue']])
                ->take(5)
                ->values(),
            'lowProducts' => $productPerformance
                ->sortBy(fn (array $product) => [$product['sold'], $product['revenue']])
                ->take(5)
                ->values(),
            'priceOptionSales' => $priceOptionSales,
        ];
    }

    /** @return array{Carbon, Carbon} */
    private function previousPeriodRange(string $period, Carbon $start, Carbon $end): array
    {
        return match ($period) {
            'monthly' => [$start->copy()->subMonth(), $start->copy()],
            'yearly' => [$start->copy()->subYear(), $start->copy()],
            default => [$start->copy()->subDays($start->diffInDays($end)), $start->copy()],
        };
    }

    /** @return array{revenue: int, costOfGoodsSold: int, expenses: int, netProfit: int} */
    /** @param array<int, int> $tenantIds */
    private function summaryForRange(array $tenantIds, Carbon $start, Carbon $end): array
    {
        $revenue = (int) Transaction::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('status', TransactionStatus::Completed)
            ->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->sum('total');
        $expenses = (int) Expense::query()
            ->whereIn('tenant_id', $tenantIds)
            ->where('expense_date', '>=', $start->toDateString())
            ->where('expense_date', '<', $end->toDateString())
            ->sum('amount');
        $costOfGoodsSold = (int) TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereIn('transactions.tenant_id', $tenantIds)
            ->where('transactions.status', TransactionStatus::Completed->value)
            ->where('transactions.created_at', '>=', $start)
            ->where('transactions.created_at', '<', $end)
            ->sum('transaction_items.total_cost_snapshot');

        return [
            'revenue' => $revenue,
            'costOfGoodsSold' => $costOfGoodsSold,
            'expenses' => $expenses,
            'netProfit' => $revenue - $costOfGoodsSold - $expenses,
        ];
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     * @param  Collection<int, Expense>  $expenses
     * @return array<int, array{key: string, label: string, fullLabel: string, revenue: int, expenses: int, netProfit: int, transactions: int}>
     */
    private function buildBreakdown(
        Carbon $start,
        Carbon $end,
        string $granularity,
        Collection $transactions,
        Collection $expenses,
        Collection $supplierPayments,
    ): array {
        $buckets = $this->emptyBuckets($start, $end, $granularity);

        foreach ($transactions as $transaction) {
            $key = $this->bucketKey($transaction->created_at, $granularity);

            if (isset($buckets[$key])) {
                $buckets[$key]['revenue'] += (int) $transaction->total;
                $buckets[$key]['costOfGoodsSold'] += (int) $transaction->cost_of_goods_sold;
                $buckets[$key]['transactions']++;
            }
        }

        foreach ($expenses as $expense) {
            $bucketDate = $expense->expense_date;

            if ($granularity === 'hourly') {
                $bucketDate = $expense->created_at?->isSameDay($expense->expense_date)
                    ? $expense->created_at
                    : $expense->expense_date->copy()->startOfDay();
            }

            $key = $this->bucketKey($bucketDate, $granularity);

            if (isset($buckets[$key])) {
                $buckets[$key]['expenses'] += (int) $expense->amount;
                $buckets[$key]['operatingExpenses'] += (int) $expense->amount;
            }
        }

        foreach ($supplierPayments as $payment) {
            $bucketDate = $granularity === 'hourly' && $payment->created_at?->isSameDay($payment->payment_date)
                ? $payment->created_at : $payment->payment_date->copy()->startOfDay();
            $key = $this->bucketKey($bucketDate, $granularity);
            if (isset($buckets[$key])) {
                $buckets[$key]['supplierPayments'] += (int) $payment->amount;
            }
        }

        return collect($buckets)
            ->map(function (array $bucket): array {
                $bucket['netProfit'] = $bucket['revenue']
                    - $bucket['costOfGoodsSold']
                    - $bucket['operatingExpenses'];

                return $bucket;
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, array{key: string, label: string, fullLabel: string, revenue: int, expenses: int, netProfit: int, transactions: int}>
     */
    private function emptyBuckets(Carbon $start, Carbon $end, string $granularity): array
    {
        $buckets = [];

        if ($granularity === 'hourly') {
            foreach (range(0, 23) as $hour) {
                $key = str_pad((string) $hour, 2, '0', STR_PAD_LEFT);
                $buckets[$key] = ['hour' => $hour] + $this->emptyBucket($key, "{$key}:00", "Pukul {$key}:00");
            }

            return $buckets;
        }

        $cursor = $start->copy()->startOfDay();

        if ($granularity === 'monthly') {
            $cursor->startOfMonth();
        }

        while ($cursor->lt($end)) {
            $key = $this->bucketKey($cursor, $granularity);
            $label = $granularity === 'monthly'
                ? $cursor->translatedFormat('M')
                : $cursor->translatedFormat('d M');
            $fullLabel = $granularity === 'monthly'
                ? $cursor->translatedFormat('F Y')
                : $cursor->translatedFormat('l, d F Y');
            $buckets[$key] = $this->emptyBucket($key, $label, $fullLabel);
            $granularity === 'monthly' ? $cursor->addMonth() : $cursor->addDay();
        }

        return $buckets;
    }

    /**
     * @return array{key: string, label: string, fullLabel: string, revenue: int, expenses: int, netProfit: int, transactions: int}
     */
    private function emptyBucket(string $key, string $label, string $fullLabel): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'fullLabel' => $fullLabel,
            'revenue' => 0,
            'expenses' => 0,
            'operatingExpenses' => 0,
            'supplierPayments' => 0,
            'costOfGoodsSold' => 0,
            'netProfit' => 0,
            'transactions' => 0,
        ];
    }

    private function bucketKey(Carbon $date, string $granularity): string
    {
        return match ($granularity) {
            'hourly' => $date->format('H'),
            'monthly' => $date->format('Y-m'),
            default => $date->toDateString(),
        };
    }

    /** @return array{value: int, previousValue: int, previousFormatted: string, percentage: float|null} */
    private function comparison(int $current, int $previous): array
    {
        return [
            'value' => $current,
            'previousValue' => $previous,
            'previousFormatted' => $this->formatRupiah($previous),
            'percentage' => $previous === 0
                ? ($current === 0 ? 0.0 : null)
                : round((($current - $previous) / abs($previous)) * 100, 1),
        ];
    }

    /** @return array{title: string, subtitle: string, granularityLabel: string, periodBadge: string} */
    private function chartMeta(string $granularity, string $periodLabel): array
    {
        [$title, $subtitle, $granularityLabel] = match ($granularity) {
            'hourly' => ['Arus Keuangan per Jam', 'Uang masuk dan biaya sepanjang hari', 'Jam'],
            'monthly' => ['Arus Keuangan Bulanan', 'Ringkasan setiap bulan pada periode terpilih', 'Bulan'],
            default => ['Arus Keuangan Harian', 'Ringkasan setiap tanggal pada periode terpilih', 'Tanggal'],
        };

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'granularityLabel' => $granularityLabel,
            'periodBadge' => $periodLabel,
        ];
    }

    private function previousPeriodLabel(string $period): string
    {
        return match ($period) {
            'daily' => 'dibandingkan hari sebelumnya',
            'monthly' => 'dibandingkan bulan sebelumnya',
            'yearly' => 'dibandingkan tahun sebelumnya',
            default => 'dibandingkan rentang sebelumnya',
        };
    }

    private function formatRupiah(int $value): string
    {
        $prefix = $value < 0 ? '-Rp ' : 'Rp ';

        return $prefix.number_format(abs($value), 0, ',', '.');
    }
}
