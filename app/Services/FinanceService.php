<?php

namespace App\Services;

use App\Models\Credit;
use App\Models\CreditPayment;
use App\Models\Expense;
use App\Models\FixedExpense;
use App\Models\Purchase;
use App\Models\Saving;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

/**
 * Calculs des entrées / sorties.
 *  Entrées = achats payés (espèces + mobile money) + remboursements de crédits
 *  Sorties = dépenses quotidiennes + dépenses fixes du mois
 */
class FinanceService
{
    /** Totaux par jour pour un mois donné. */
    public function dailySummary(CarbonInterface $month): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $salesEsp = $this->sumByDay(Purchase::where('payment_mode', Purchase::ESPECES), 'total', $start, $end);
        $salesMob = $this->sumByDay(Purchase::where('payment_mode', Purchase::MOBILE), 'total', $start, $end);
        $creditSales = $this->sumByDay(Purchase::where('payment_mode', Purchase::CREDIT), 'total', $start, $end);
        $repEsp = $this->sumByDay(CreditPayment::where('payment_method', Purchase::ESPECES), 'amount', $start, $end);
        $repMob = $this->sumByDay(CreditPayment::where('payment_method', Purchase::MOBILE), 'amount', $start, $end);
        $expenses = $this->sumByDay(Expense::query(), 'amount', $start, $end);

        $days = [];
        $cumul = 0;
        foreach (CarbonPeriod::create($start, $end) as $day) {
            $k = $day->toDateString();
            $especes = ($salesEsp[$k] ?? 0) + ($repEsp[$k] ?? 0);
            $mobile = ($salesMob[$k] ?? 0) + ($repMob[$k] ?? 0);
            $in = $especes + $mobile;
            $out = $expenses[$k] ?? 0;
            $cumul += $in - $out;
            $days[$k] = [
                'date' => $day->copy(),
                'sales' => ($salesEsp[$k] ?? 0) + ($salesMob[$k] ?? 0) + ($creditSales[$k] ?? 0),
                'especes' => $especes,
                'mobile' => $mobile,
                'cash' => ($salesEsp[$k] ?? 0) + ($salesMob[$k] ?? 0),
                'credit_sales' => $creditSales[$k] ?? 0,
                'repayments' => ($repEsp[$k] ?? 0) + ($repMob[$k] ?? 0),
                'in' => $in,
                'out' => $out,
                'balance' => $in - $out,
                'cumul' => $cumul,
            ];
        }

        return $days;
    }

    /** Totaux d'un mois (avec dépenses fixes). */
    public function monthTotals(CarbonInterface $month): array
    {
        $t = $this->periodTotals($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        $t['fixed'] = (float) FixedExpense::forMonth($month)->sum('amount');
        $t['out'] = $t['expenses'] + $t['fixed'];
        $t['balance'] = $t['in'] - $t['out'];
        $t['savings'] = $this->savingsBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        $t['after_savings'] = $t['balance'] - $t['savings'];

        return $t;
    }

    /** Totaux d'une journée (sans dépenses fixes). */
    public function dayTotals(CarbonInterface $day): array
    {
        return $this->periodTotals($day->copy()->startOfDay(), $day->copy()->startOfDay());
    }

    /** Résumé des 12 mois d'une année. */
    public function yearSummary(int $year): array
    {
        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $month = Carbon::create($year, $m, 1);
            $months[$m] = ['month' => $month] + $this->monthTotals($month);
        }

        return $months;
    }

    /**
     * Caisse actuelle = tout ce qui a été encaissé (espèces + mobile money)
     *                 − dépenses quotidiennes − dépenses fixes (jusqu'au mois en cours)
     *                 − épargne nette (versements − retraits).
     */
    public function cashBox(): array
    {
        $sales = Purchase::selectRaw('payment_mode, SUM(total) as s')->groupBy('payment_mode')->pluck('s', 'payment_mode');
        $reps = CreditPayment::selectRaw('payment_method, SUM(amount) as s')->groupBy('payment_method')->pluck('s', 'payment_method');

        $especes = (float) ($sales[Purchase::ESPECES] ?? 0) + (float) ($reps[Purchase::ESPECES] ?? 0);
        $mobile = (float) ($sales[Purchase::MOBILE] ?? 0) + (float) ($reps[Purchase::MOBILE] ?? 0);
        $expenses = (float) Expense::whereDate('date', '<=', now()->toDateString())->sum('amount');
        $fixed = $this->fixedUntil(now());
        $savings = Saving::balance();

        return [
            'especes' => $especes,
            'mobile' => $mobile,
            'in' => $especes + $mobile,
            'expenses' => $expenses,
            'fixed' => $fixed,
            'savings' => $savings,
            'balance' => $especes + $mobile - $expenses - $fixed - $savings,
        ];
    }

    /** Total des dépenses fixes depuis leur début jusqu'au mois donné inclus. */
    public function fixedUntil(CarbonInterface $month): float
    {
        $limit = $month->copy()->startOfMonth();
        $total = 0.0;
        foreach (FixedExpense::all() as $f) {
            $from = $f->start_date->copy()->startOfMonth();
            $to = $f->end_date ? $f->end_date->copy()->startOfMonth()->min($limit) : $limit;
            if ($from->lte($to)) {
                $total += ((int) $from->diffInMonths($to) + 1) * (float) $f->amount;
            }
        }

        return $total;
    }

    /** Épargne nette (versements − retraits) sur une période. */
    public function savingsBetween(CarbonInterface $start, CarbonInterface $end): float
    {
        $range = [$start->toDateString(), $end->toDateString()];

        return (float) Saving::whereBetween('date', $range)->where('type', Saving::DEPOT)->sum('amount')
            - (float) Saving::whereBetween('date', $range)->where('type', Saving::RETRAIT)->sum('amount');
    }

    public function outstandingCredits(): float
    {
        return (float) Credit::open()->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as rest')->value('rest');
    }

    private function periodTotals(CarbonInterface $start, CarbonInterface $end): array
    {
        $range = [$start->toDateString(), $end->toDateString()];

        $sales = Purchase::whereBetween('date', $range)->selectRaw('payment_mode, SUM(total) as s')->groupBy('payment_mode')->pluck('s', 'payment_mode');
        $reps = CreditPayment::whereBetween('date', $range)->selectRaw('payment_method, SUM(amount) as s')->groupBy('payment_method')->pluck('s', 'payment_method');
        $expenses = (float) Expense::whereBetween('date', $range)->sum('amount');

        $salesEsp = (float) ($sales[Purchase::ESPECES] ?? 0);
        $salesMob = (float) ($sales[Purchase::MOBILE] ?? 0);
        $creditSales = (float) ($sales[Purchase::CREDIT] ?? 0);
        $repEsp = (float) ($reps[Purchase::ESPECES] ?? 0);
        $repMob = (float) ($reps[Purchase::MOBILE] ?? 0);
        $in = $salesEsp + $salesMob + $repEsp + $repMob;

        return [
            'sales' => $salesEsp + $salesMob + $creditSales,
            'sales_especes' => $salesEsp,
            'sales_mobile' => $salesMob,
            'cash' => $salesEsp + $salesMob,
            'credit_sales' => $creditSales,
            'repayments' => $repEsp + $repMob,
            'especes' => $salesEsp + $repEsp,
            'mobile' => $salesMob + $repMob,
            'expenses' => $expenses,
            'fixed' => 0.0,
            'in' => $in,
            'out' => $expenses,
            'balance' => $in - $expenses,
        ];
    }

    private function sumByDay($query, string $column, CarbonInterface $start, CarbonInterface $end): array
    {
        return $query->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("DATE(date) as d, SUM($column) as s")
            ->groupBy('d')
            ->pluck('s', 'd')
            ->map(fn ($v) => (float) $v)
            ->all();
    }
}
