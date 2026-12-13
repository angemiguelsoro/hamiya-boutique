<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Crédit client : somme due à la boutique.
 * Ses articles sont des achats (purchases) en mode « credit » liés par credit_id.
 * Montant du crédit = somme des (prix × quantité) de ses articles.
 */
class Credit extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return $this->client_name.' — '.money($this->amount);
    }

    protected $fillable = [
        'date', 'client_name', 'client_phone', 'description',
        'amount', 'amount_paid', 'due_date', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CreditPayment::class)->orderBy('date');
    }

    /** Articles du crédit. */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class)->orderBy('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereColumn('amount_paid', '<', 'amount');
    }

    public function remaining(): float
    {
        return max(0, (float) $this->amount - (float) $this->amount_paid);
    }

    public function isPaid(): bool
    {
        return $this->remaining() <= 0;
    }

    public function isOverdue(): bool
    {
        return ! $this->isPaid() && $this->due_date && $this->due_date->isPast() && ! $this->due_date->isToday();
    }

    public function status(): string
    {
        return match (true) {
            $this->isPaid() => 'Soldé',
            $this->isOverdue() => 'En retard',
            (float) $this->amount_paid > 0 => 'Partiel',
            default => 'En cours',
        };
    }

    public function recalculatePaid(): void
    {
        $this->amount_paid = $this->payments()->sum('amount');
        $this->save();
    }

    /**
     * Recalcule le montant à partir des articles.
     * Supprime le crédit s'il n'a plus d'article ni de remboursement.
     */
    public function syncFromPurchases(): void
    {
        $items = $this->purchases()->get();

        if ($items->isEmpty()) {
            if ($this->payments()->exists()) {
                throw ValidationException::withMessages(['payment_mode' => 'Ce crédit a déjà des remboursements : il doit garder au moins un article.']);
            }
            $this->delete();

            return;
        }

        $this->amount = $items->sum('total');
        $this->description = Str::limit($items->map(fn ($p) => $p->quantity.' × '.$p->label)->implode(', '), 250);

        if ((float) $this->amount_paid > (float) $this->amount) {
            throw ValidationException::withMessages(['lines' => 'Le montant du crédit ne peut pas être inférieur aux remboursements déjà reçus ('.money($this->amount_paid).').']);
        }
        $this->save();
    }
}
