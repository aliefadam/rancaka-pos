<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class ReportPeriodService
{
    /**
     * @return array{period: string, date: string, month: string, year: string, start_date: string, end_date: string}
     */
    public function resolveFilters(Request $request): array
    {
        $requestedPeriod = $request->string('period')->toString();
        $period = in_array($requestedPeriod, ['daily', 'monthly', 'yearly', 'custom'], true)
            ? $requestedPeriod
            : 'daily';
        $today = Carbon::today();
        $date = $this->parseDate($request->string('date')->toString(), $today);
        $month = $this->parseMonth($request->string('month')->toString(), $today);
        $year = $this->parseYear($request->string('year')->toString(), $today->year);
        $startDate = $this->parseDate($request->string('start_date')->toString(), $today->copy()->subDays(29));
        $endDate = $this->parseDate($request->string('end_date')->toString(), $today);

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        if ($startDate->diffInDays($endDate) > 365) {
            $startDate = $endDate->copy()->subDays(365);
        }

        return [
            'period' => $period,
            'date' => $date->toDateString(),
            'month' => $month->format('Y-m'),
            'year' => (string) $year,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
        ];
    }

    /**
     * @param  array{period: string, date: string, month: string, year: string, start_date: string, end_date: string}  $filters
     * @return array{Carbon, Carbon, string, string}
     */
    public function periodRange(array $filters): array
    {
        return match ($filters['period']) {
            'monthly' => $this->monthlyRange($filters['month']),
            'yearly' => $this->yearlyRange((int) $filters['year']),
            'custom' => $this->customRange($filters['start_date'], $filters['end_date']),
            default => $this->dailyRange($filters['date']),
        };
    }

    /** @return array{Carbon, Carbon, string, string} */
    private function dailyRange(string $date): array
    {
        $start = Carbon::parse($date)->startOfDay();

        return [$start, $start->copy()->addDay(), $start->translatedFormat('d F Y'), 'hourly'];
    }

    /** @return array{Carbon, Carbon, string, string} */
    private function monthlyRange(string $month): array
    {
        $start = Carbon::parse("{$month}-01")->startOfMonth();

        return [$start, $start->copy()->addMonth(), $start->translatedFormat('F Y'), 'daily'];
    }

    /** @return array{Carbon, Carbon, string, string} */
    private function yearlyRange(int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();

        return [$start, $start->copy()->addYear(), (string) $year, 'monthly'];
    }

    /** @return array{Carbon, Carbon, string, string} */
    private function customRange(string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay()->addDay();
        $granularity = $start->diffInDays($end) <= 62 ? 'daily' : 'monthly';

        return [
            $start,
            $end,
            $start->translatedFormat('d M Y').' – '.$end->copy()->subDay()->translatedFormat('d M Y'),
            $granularity,
        ];
    }

    private function parseDate(string $value, Carbon $fallback): Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $fallback->copy()->startOfDay();
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value)->startOfDay();

            return $date->toDateString() === $value ? $date : $fallback->copy()->startOfDay();
        } catch (Throwable) {
            return $fallback->copy()->startOfDay();
        }
    }

    private function parseMonth(string $value, Carbon $fallback): Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}$/', $value)) {
            return $fallback->copy()->startOfMonth();
        }

        try {
            $month = Carbon::createFromFormat('Y-m-d', "{$value}-01")->startOfMonth();

            return $month->format('Y-m') === $value ? $month : $fallback->copy()->startOfMonth();
        } catch (Throwable) {
            return $fallback->copy()->startOfMonth();
        }
    }

    private function parseYear(string $value, int $fallback): int
    {
        $year = filter_var($value, FILTER_VALIDATE_INT);

        return $year !== false && $year >= 2000 && $year <= Carbon::today()->year + 1
            ? $year
            : $fallback;
    }
}
