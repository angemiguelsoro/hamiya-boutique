<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Dépense fixe mensuelle (loyer, électricité, salaires…). */
class FixedExpense extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return $this->label.' — '.money($this->amount).' / mois';
    }

    public const CATEGORIES = ['Loyer', 'Électricité', 'Eau', 'Internet', 'Salaires', 'Impôts / Taxes', 'Abonnements', 'Autre'];

    protected $fillable = ['label', 'category', 'amount', 'due_day', 'start_date', 'end_date', 'note'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /** Dépenses fixes qui s'appliquent au mois donné. */
    public function scopeForMonth(Builder $query, CarbonInterface $month): Builder
    {
        $start = $month->copy()->startOfMonth()->toDateString();
        $end = $month->copy()->endOfMonth()->toDateString();

        return $query->where('start_date', '<=', $end)
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $start));
    }

    public function isActive(): bool
    {
        return $this->end_date === null || $this->end_date->isFuture() || $this->end_date->isToday();
    }
}
