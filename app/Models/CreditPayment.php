<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Remboursement d'un crédit : entrée d'argent. */
class CreditPayment extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return money($this->amount).' — crédit de '.($this->credit?->client_name ?? '#'.$this->credit_id);
    }

    protected $fillable = ['credit_id', 'date', 'amount', 'payment_method', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    public function credit(): BelongsTo
    {
        return $this->belongsTo(Credit::class);
    }
}
