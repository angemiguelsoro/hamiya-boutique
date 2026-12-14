<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/** Une ligne du journal : qui a ajouté / modifié / supprimé quoi, et quand. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = ['created' => 'Ajout', 'updated' => 'Modification', 'deleted' => 'Suppression'];

    public const SUBJECTS = [
        'Category' => 'Catalogue', 'Product' => 'Produit', 'Purchase' => 'Achat', 'Expense' => 'Dépense',
        'FixedExpense' => 'Dépense fixe', 'Credit' => 'Crédit', 'CreditPayment' => 'Remboursement',
        'Saving' => 'Épargne', 'User' => 'Utilisateur',
    ];

    /** Libellés français des champs affichés dans le détail. */
    public const FIELDS = [
        'name' => 'Nom', 'label' => 'Libellé', 'reference' => 'Référence', 'description' => 'Description',
        'category_id' => 'Catégorie', 'product_id' => 'Produit', 'purchase_price' => 'Prix d\'achat', 'price' => 'Prix de vente',
        'quantity' => 'Quantité', 'alert_quantity' => 'Seuil d\'alerte', 'is_service' => 'Service', 'image' => 'Photo',
        'date' => 'Date', 'client_name' => 'Client', 'client_phone' => 'Téléphone', 'unit_price' => 'Prix unitaire',
        'total' => 'Total', 'payment_mode' => 'Paiement', 'payment_method' => 'Paiement', 'note' => 'Note',
        'category' => 'Catégorie', 'amount' => 'Montant', 'amount_paid' => 'Déjà payé', 'due_date' => 'Échéance',
        'due_day' => 'Jour d\'échéance', 'start_date' => 'Début', 'end_date' => 'Fin', 'type' => 'Type',
        'email' => 'E-mail', 'role' => 'Rôle', 'is_active' => 'Actif', 'password' => 'Mot de passe',
    ];

    private const MONEY = ['purchase_price', 'price', 'unit_price', 'total', 'amount', 'amount_paid'];
    private const HIDDEN = ['id', 'user_id', 'credit_id', 'created_at', 'updated_at', 'remember_token', 'email_verified_at'];

    protected $fillable = ['user_id', 'user_name', 'user_role', 'action', 'subject_type', 'subject_id', 'subject_label', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Enregistre une action faite par l'utilisateur connecté. */
    public static function record(string $action, Model $model): void
    {
        $user = Auth::user();
        if (! $user) {
            return; // seeders, commandes : pas d'auteur, pas de journal
        }

        $changes = [];
        if ($action === 'updated') {
            foreach ($model->getChanges() as $key => $new) {
                if (in_array($key, self::HIDDEN, true)) {
                    continue;
                }
                $changes[$key] = $key === 'password'
                    ? ['old' => '••••', 'new' => 'modifié']
                    : ['old' => $model->getRawOriginal($key), 'new' => $new];
            }
            if (! $changes) {
                return;
            }
        } else {
            foreach ($model->getAttributes() as $key => $value) {
                if (! in_array($key, self::HIDDEN, true) && $key !== 'password' && $value !== null && $value !== '') {
                    $changes[$key] = $value;
                }
            }
        }

        static::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_role' => $user->role,
            'action' => $action,
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'subject_label' => method_exists($model, 'activityLabel') ? mb_substr($model->activityLabel(), 0, 250) : null,
            'changes' => $changes,
            'ip' => request()?->ip(),
        ]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public function subjectLabel(): string
    {
        return self::SUBJECTS[$this->subject_type] ?? $this->subject_type;
    }

    public static function fieldLabel(string $key): string
    {
        return self::FIELDS[$key] ?? $key;
    }

    /** Valeur lisible : montants, dates, oui/non, modes de paiement, rôles… */
    public static function display(mixed $value, ?string $key = null): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        if ($key === null) {
            return mb_strimwidth(is_scalar($value) ? (string) $value : json_encode($value), 0, 80, '…');
        }
        if (in_array($key, self::MONEY, true)) {
            return money($value);
        }
        if (in_array($key, ['is_active', 'is_service'], true)) {
            return $value ? 'Oui' : 'Non';
        }
        if (in_array($key, ['payment_mode', 'payment_method'], true)) {
            return Purchase::MODES[$value] ?? (string) $value;
        }
        if ($key === 'role') {
            return User::ROLES[$value] ?? (string) $value;
        }
        if ($key === 'type') {
            return Saving::TYPES[$value] ?? (string) $value;
        }
        if ($key === 'category_id') {
            return Category::find($value)?->name ?? '#'.$value;
        }
        if ($key === 'product_id') {
            return Product::find($value)?->name ?? '#'.$value;
        }
        if (in_array($key, ['date', 'due_date', 'start_date', 'end_date'], true)) {
            try {
                return Carbon::parse($value)->format('d/m/Y');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        return mb_strimwidth((string) $value, 0, 80, '…');
    }
}
