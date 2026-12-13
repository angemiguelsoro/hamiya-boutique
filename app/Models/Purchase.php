<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Achat d'un client (vente) : entrée d'argent si payé en espèces ou mobile money. */
class Purchase extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return $this->quantity.' × '.$this->label.' — '.money($this->total).($this->client_name ? ' ('.$this->client_name.')' : '');
    }

    public const ESPECES = 'especes';
    public const MOBILE = 'mobile_money';
    public const CREDIT = 'credit';

    public const MODES = [self::ESPECES => 'Espèces', self::MOBILE => 'Mobile Money', self::CREDIT => 'Crédit'];

    /** Moyens de paiement pour encaisser (achats et remboursements). */
    public const METHODS = [self::ESPECES => 'Espèces', self::MOBILE => 'Mobile Money'];

    protected $fillable = [
        'date', 'product_id', 'label', 'client_name', 'quantity',
        'unit_price', 'total', 'payment_mode', 'credit_id', 'note', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'unit_price' => 'decimal:2',
            'total' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function credit(): BelongsTo
    {
        return $this->belongsTo(Credit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
