<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

/** Épargne : un versement sort de la caisse, un retrait y revient. */
class Saving extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return (self::TYPES[$this->type] ?? $this->type).' — '.money($this->amount);
    }

    public const DEPOT = 'depot';
    public const RETRAIT = 'retrait';
    public const TYPES = [self::DEPOT => 'Versement', self::RETRAIT => 'Retrait'];

    protected $fillable = ['date', 'type', 'amount', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    /** Montant signé : + pour un versement, − pour un retrait. */
    public function signedAmount(): float
    {
        return $this->type === self::RETRAIT ? -(float) $this->amount : (float) $this->amount;
    }

    /** Solde net de l'épargne (versements − retraits), éventuellement jusqu'à une date. */
    public static function balance(?string $until = null, ?int $exceptId = null): float
    {
        $q = static::query()
            ->when($until, fn ($q) => $q->whereDate('date', '<=', $until))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId));

        return (float) (clone $q)->where('type', self::DEPOT)->sum('amount')
            - (float) (clone $q)->where('type', self::RETRAIT)->sum('amount');
    }
}
