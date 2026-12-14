<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Credit;
use App\Models\Expense;
use App\Models\FixedExpense;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Database\Seeder;

/** Données d'exemple : php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Robes' => [['Robe wax longue', 18000, 25000, 12], ['Robe de soirée satin', 30000, 45000, 4]],
            'Ensembles' => [['Ensemble bazin brodé', 25000, 38000, 6]],
            'Sacs' => [['Sac à main cuir', 15000, 22000, 8], ['Pochette perlée', 5000, 9000, 2]],
            'Chaussures' => [['Sandales dorées', 8000, 13000, 10]],
            'Bijoux & Accessoires' => [['Parure dorée', 6000, 10000, 15], ['Foulard soie', 3000, 6000, 20]],
            'Parfums & Cosmétiques' => [['Parfum oriental 100 ml', 12000, 20000, 3]],
        ];
        $products = collect();
        foreach ($catalog as $cat => $items) {
            $category = Category::firstOrCreate(['name' => $cat]);
            foreach ($items as [$name, $cost, $price, $qty]) {
                $products->push(Product::create([
                    'category_id' => $category->id, 'name' => $name, 'purchase_price' => $cost,
                    'price' => $price, 'quantity' => $qty + 10, 'alert_quantity' => 2,
                ]));
            }
        }

        FixedExpense::create(['label' => 'Loyer boutique', 'category' => 'Loyer', 'amount' => 75000, 'due_day' => 5, 'start_date' => now()->subMonths(6)->startOfMonth()]);
        FixedExpense::create(['label' => 'Électricité', 'category' => 'Électricité', 'amount' => 15000, 'due_day' => 15, 'start_date' => now()->subMonths(6)->startOfMonth()]);
        FixedExpense::create(['label' => 'Salaire vendeuse', 'category' => 'Salaires', 'amount' => 60000, 'due_day' => 30, 'start_date' => now()->subMonths(6)->startOfMonth()]);

        for ($i = 40; $i >= 0; $i--) {
            $day = now()->subDays($i);
            foreach (range(1, rand(1, 4)) as $_) {
                $p = $products->random();
                $q = rand(1, 2);
                if ($p->quantity < $q) {
                    continue;
                }
                $p->decrement('quantity', $q);
                $credit = rand(1, 6) === 1;
                $purchase = Purchase::create([
                    'date' => $day, 'product_id' => $p->id, 'label' => $p->name, 'quantity' => $q,
                    'unit_price' => $p->price, 'total' => $q * $p->price,
                    'payment_mode' => $credit ? 'credit' : fake()->randomElement(['especes', 'especes', 'mobile_money']),
                    'client_name' => $credit ? fake()->firstName().' '.fake()->lastName() : null,
                ]);
                if ($credit) {
                    $c = Credit::create(['date' => $day, 'client_name' => $purchase->client_name, 'description' => $q.' × '.$p->name,
                        'amount' => $purchase->total, 'due_date' => $day->copy()->addDays(15)]);
                    $purchase->update(['credit_id' => $c->id]);
                    if (rand(0, 1)) {
                        $c->payments()->create(['date' => $day->copy()->addDays(rand(1, 10))->min(now()), 'amount' => round($c->amount / 2), 'payment_method' => fake()->randomElement(['especes', 'mobile_money'])]);
                        $c->recalculatePaid();
                    }
                }
            }
            if (rand(0, 2)) {
                Expense::create(['date' => $day, 'label' => fake()->randomElement(['Transport', 'Sachets & emballages', 'Crédit téléphone', 'Repas', 'Nettoyage']),
                    'category' => fake()->randomElement(Expense::CATEGORIES), 'amount' => rand(5, 50) * 100]);
            }
        }
    }
}
