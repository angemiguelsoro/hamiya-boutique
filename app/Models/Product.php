<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use LogsActivity;

    protected $fillable = [
        'category_id', 'name', 'reference', 'description',
        'purchase_price', 'price', 'quantity', 'alert_quantity', 'is_service', 'image',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'price' => 'decimal:2',
            'quantity' => 'integer',
            'alert_quantity' => 'integer',
            'is_service' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('is_service', false)->whereColumn('quantity', '<=', 'alert_quantity');
    }

    public function isLowStock(): bool
    {
        return ! $this->is_service && $this->quantity <= $this->alert_quantity;
    }

    public function stockValue(): float
    {
        return (float) $this->price * $this->quantity;
    }

    /** Retire du stock (verrouillé) ou lève une erreur si stock insuffisant. */
    public static function takeStock(int $productId, int $qty, string $field = 'quantity'): void
    {
        $product = static::lockForUpdate()->findOrFail($productId);
        if ($product->is_service) {
            return; // un service n'a pas de stock
        }
        if ($product->quantity < $qty) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $field => "Stock insuffisant pour « {$product->name} » : {$product->quantity} disponible(s).",
            ]);
        }
        static::whereKey($productId)->decrement('quantity', $qty); // requête directe : la vente est déjà au journal
    }

    /** Remet en stock (annulation d'une vente) ; sans effet pour un service. */
    public static function restoreStock(int $productId, int $qty): void
    {
        static::whereKey($productId)->where('is_service', false)->increment('quantity', $qty);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
