<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Services de photocopie / impression (sans stock).
 * php artisan db:seed --class=ServicesSeeder --force
 * Sans risque à relancer : un service déjà présent (même nom) n'est pas modifié.
 */
class ServicesSeeder extends Seeder
{
    public const SERVICES = [
        'Photocopie noir & blanc' => 25,
        'Photocopie couleur' => 50,
        'Impression noir & blanc' => 50,
        'Impression couleur' => 100,
        'Photocopie pièce noir & blanc' => 100,
        'Photocopie pièce couleur' => 200,
        'Photos minute' => 500,
        'Papier millimétré' => 100,
        'Enveloppe' => 100,
        'Reliure' => 300,
        'Chemise' => 100,
    ];

    public function run(): void
    {
        $category = Category::firstOrCreate(
            ['name' => 'Photocopie & impression'],
            ['description' => 'Services : photocopie, impression, traitement de texte, fournitures.'],
        );

        foreach (self::SERVICES as $name => $price) {
            Product::firstOrCreate(['name' => $name], [
                'category_id' => $category->id,
                'price' => $price,
                'purchase_price' => 0,
                'quantity' => 0,
                'alert_quantity' => 0,
                'is_service' => true,
            ]);
        }
    }
}
