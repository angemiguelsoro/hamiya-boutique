<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use LogsActivity;

    public function activityLabel(): string
    {
        return $this->label.' — '.money($this->amount);
    }

    public const CATEGORIES = [
        'Transport', 'Marchandises', 'Nourriture', 'Communication',
        'Entretien', 'Emballage', 'Divers',
    ];

    protected $fillable = ['date', 'label', 'category', 'amount', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
