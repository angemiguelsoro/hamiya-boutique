<?php

namespace Tests\Feature;

use App\Models\Credit;
use App\Models\Expense;
use App\Models\FixedExpense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoutiqueTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Connexion')->assertSee('js/password-toggle.js', false);
    }

    public function test_login_and_inactive_user_refused(): void
    {
        $u = User::factory()->create(['password' => 'secret123', 'role' => 'admin']);
        $this->post('/login', ['email' => $u->email, 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->post('/logout');

        $off = User::factory()->create(['password' => 'secret123', 'is_active' => false]);
        $this->post('/login', ['email' => $off->email, 'password' => 'secret123'])->assertSessionHasErrors('email');
    }

    public function test_every_page_renders_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $admin = $this->user('super_admin');
        $p = Product::first();
        $c = Credit::first();

        $urls = ['/', '/comptabilite', '/comptabilite?mois=2026-01', '/categories', '/categories/create', '/produits', '/produits?stock=faible',
            '/produits/create', "/produits/{$p->id}", "/produits/{$p->id}/edit", '/achats', '/achats/create', '/achats?mode=credit', '/achats?mode=mobile_money', '/achats?jour=2026-12-01',
            '/depenses', '/depenses/create', '/depenses-fixes', '/depenses-fixes/create', '/credits', '/credits?statut=tous',
            '/credits/create', '/epargne', '/epargne/create', "/credits/{$c->id}", "/credits/{$c->id}/edit", '/utilisateurs', '/utilisateurs/create', '/journal', '/profil',
            '/achats/'.Purchase::first()->id.'/edit', '/depenses/'.Expense::first()->id.'/edit', '/depenses-fixes/'.FixedExpense::first()->id.'/edit'];

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_viewer_is_read_only(): void
    {
        $viewer = $this->user('viewer');
        $this->actingAs($viewer)->get('/produits')->assertOk()->assertDontSee('Nouveau produit');
        $this->actingAs($viewer)->get('/produits/create')->assertForbidden();
        $this->actingAs($viewer)->post('/depenses', ['date' => now()->toDateString(), 'label' => 'x', 'amount' => 10])->assertForbidden();
        $this->actingAs($viewer)->get('/utilisateurs')->assertForbidden();
    }

    public function test_admin_cannot_manage_users(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/produits/create')->assertOk();
        $this->actingAs($admin)->get('/utilisateurs')->assertForbidden();
    }

    public function test_purchase_updates_stock_and_credit_flow(): void
    {
        $admin = $this->user('admin');
        $product = Product::create(['name' => 'Robe', 'price' => 10000, 'quantity' => 5, 'alert_quantity' => 1]);

        // achat comptant
        $this->actingAs($admin)->post('/achats', ['date' => now()->toDateString(), 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10000, 'payment_mode' => 'especes'])
            ->assertRedirect();
        $this->assertSame(3, $product->fresh()->quantity);

        // stock insuffisant
        $this->actingAs($admin)->post('/achats', ['date' => now()->toDateString(), 'product_id' => $product->id, 'quantity' => 10, 'unit_price' => 10000, 'payment_mode' => 'especes'])
            ->assertSessionHasErrors('quantity');

        // achat à crédit -> crée un crédit
        $this->actingAs($admin)->post('/achats', ['date' => now()->toDateString(), 'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10000, 'payment_mode' => 'credit', 'client_name' => 'Awa'])
            ->assertRedirect();
        $credit = Credit::firstOrFail();
        $this->assertEquals(10000, $credit->amount);

        // remboursement partiel
        $this->actingAs($admin)->post("/credits/{$credit->id}/paiements", ['date' => now()->toDateString(), 'amount' => 4000, 'payment_method' => 'mobile_money'])->assertRedirect();
        $this->assertEquals(4000, $credit->fresh()->amount_paid);
        $this->actingAs($admin)->post("/credits/{$credit->id}/paiements", ['date' => now()->toDateString(), 'amount' => 9000, 'payment_method' => 'especes'])->assertSessionHasErrors('amount');

        // dépenses + fixes
        Expense::create(['date' => now(), 'label' => 'Transport', 'amount' => 1500]);
        FixedExpense::create(['label' => 'Loyer', 'amount' => 50000, 'start_date' => now()->startOfMonth()]);

        $totals = app(\App\Services\FinanceService::class)->monthTotals(now());
        $this->assertEquals(20000 + 4000, $totals['in']);   // comptant + remboursement
        $this->assertEquals(1500 + 50000, $totals['out']);  // quotidien + fixe
        $this->assertEquals(10000, $totals['credit_sales']);
        $this->assertEquals(20000, $totals['especes']);   // achat en espèces
        $this->assertEquals(4000, $totals['mobile']);     // remboursement mobile money

        // consultation des achats d'une date précise
        $this->actingAs($admin)->get('/achats?jour='.now()->toDateString())->assertOk()->assertSee('Total du jour');
        $this->actingAs($admin)->get('/achats?jour='.now()->subDay()->toDateString())->assertOk()->assertSee('Aucun achat ce jour-là');

        // suppression de l'achat comptant -> stock restauré
        $this->actingAs($admin)->delete('/achats/'.Purchase::where('payment_mode', 'especes')->first()->id);
        $this->assertSame(4, $product->fresh()->quantity);
    }

    public function test_credit_with_product_lines(): void
    {
        $admin = $this->user('admin');
        $robe = Product::create(['name' => 'Robe', 'price' => 15000, 'quantity' => 5, 'alert_quantity' => 1]);
        $sac = Product::create(['name' => 'Sac', 'price' => 8000, 'quantity' => 3, 'alert_quantity' => 1]);

        $this->actingAs($admin)->get('/credits/create')->assertOk()->assertSee('Montant total du crédit');

        // 2 robes × 15 000 + 1 sac × 8 000 + 3 foulards (hors catalogue) × 2 000 = 44 000
        $this->actingAs($admin)->post('/credits', [
            'date' => now()->toDateString(), 'client_name' => 'Fatou',
            'lines' => [
                ['product_id' => $robe->id, 'quantity' => 2, 'unit_price' => 15000],
                ['product_id' => $sac->id, 'quantity' => 1, 'unit_price' => 8000],
                ['product_id' => '', 'label' => 'Foulard', 'quantity' => 3, 'unit_price' => 2000],
            ],
        ])->assertRedirect();

        $credit = Credit::firstOrFail();
        $this->assertEquals(44000, $credit->amount);
        $this->assertSame(3, $credit->purchases()->count());
        $this->assertSame(3, $robe->fresh()->quantity);
        $this->assertSame(2, $sac->fresh()->quantity);
        $this->actingAs($admin)->get("/credits/{$credit->id}")->assertOk()->assertSee('Foulard');
        $this->actingAs($admin)->get("/credits/{$credit->id}/edit")->assertOk();

        // ligne sans produit ni nom -> erreur ; stock insuffisant -> erreur
        $this->actingAs($admin)->post('/credits', ['date' => now()->toDateString(), 'client_name' => 'X',
            'lines' => [['product_id' => '', 'label' => '', 'quantity' => 1, 'unit_price' => 100]]])->assertSessionHasErrors('lines.0.label');
        $this->actingAs($admin)->post('/credits', ['date' => now()->toDateString(), 'client_name' => 'X',
            'lines' => [['product_id' => $sac->id, 'quantity' => 9, 'unit_price' => 100]]])->assertSessionHasErrors('lines.0.quantity');

        // modification : 1 robe seulement -> 15 000, stock restauré
        $this->actingAs($admin)->put("/credits/{$credit->id}", ['date' => now()->toDateString(), 'client_name' => 'Fatou',
            'lines' => [['product_id' => $robe->id, 'quantity' => 1, 'unit_price' => 15000]]])->assertRedirect();
        $this->assertEquals(15000, $credit->fresh()->amount);
        $this->assertSame(4, $robe->fresh()->quantity);
        $this->assertSame(3, $sac->fresh()->quantity);

        // remboursement de 10 000 puis tentative de baisser le crédit à 5 000 -> refusé
        $this->actingAs($admin)->post("/credits/{$credit->id}/paiements", ['date' => now()->toDateString(), 'amount' => 10000, 'payment_method' => 'especes']);
        $this->actingAs($admin)->put("/credits/{$credit->id}", ['date' => now()->toDateString(), 'client_name' => 'Fatou',
            'lines' => [['product_id' => '', 'label' => 'Divers', 'quantity' => 1, 'unit_price' => 5000]]])->assertSessionHasErrors('lines');
        $this->assertEquals(15000, $credit->fresh()->amount);

        // suppression -> stock restauré
        $this->actingAs($admin)->delete("/credits/{$credit->id}")->assertRedirect();
        $this->assertSame(5, $robe->fresh()->quantity);
        $this->assertSame(0, Purchase::count());
    }

    public function test_cash_box_and_savings(): void
    {
        $admin = $this->user('admin');
        Purchase::create(['date' => now(), 'label' => 'A', 'quantity' => 1, 'unit_price' => 50000, 'total' => 50000, 'payment_mode' => 'especes']);
        Purchase::create(['date' => now(), 'label' => 'B', 'quantity' => 1, 'unit_price' => 30000, 'total' => 30000, 'payment_mode' => 'mobile_money']);
        Expense::create(['date' => now(), 'label' => 'Transport', 'amount' => 5000]);
        // fixe : 10 000 / mois depuis 2 mois avant -> 3 mois = 30 000
        FixedExpense::create(['label' => 'Loyer', 'amount' => 10000, 'start_date' => now()->subMonths(2)->startOfMonth()]);

        $this->actingAs($admin)->get('/epargne')->assertOk();
        $this->actingAs($admin)->get('/epargne/create')->assertOk();
        $this->actingAs($admin)->post('/epargne', ['date' => now()->toDateString(), 'type' => 'depot', 'amount' => 20000])->assertRedirect();
        $this->actingAs($admin)->post('/epargne', ['date' => now()->toDateString(), 'type' => 'retrait', 'amount' => 5000])->assertRedirect();
        $this->actingAs($admin)->post('/epargne', ['date' => now()->toDateString(), 'type' => 'retrait', 'amount' => 99999])->assertSessionHasErrors('amount');

        $box = app(\App\Services\FinanceService::class)->cashBox();
        $this->assertEquals(50000, $box['especes']);
        $this->assertEquals(30000, $box['mobile']);
        $this->assertEquals(30000, $box['fixed']);
        $this->assertEquals(15000, $box['savings']);
        $this->assertEquals(80000 - 5000 - 30000 - 15000, $box['balance']);

        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Caisse actuelle')->assertSee('30 000 FCFA');
        $this->actingAs($this->user('viewer'))->post('/epargne', ['date' => now()->toDateString(), 'type' => 'depot', 'amount' => 1])->assertForbidden();
    }

    public function test_activity_log_records_admin_actions(): void
    {
        $super = $this->user('super_admin');
        $admin = User::factory()->create(['name' => 'Aïcha Admin', 'role' => 'admin']);

        $this->actingAs($admin)->post('/categories', ['name' => 'Pagnes']);
        $cat = \App\Models\Category::where('name', 'Pagnes')->first();
        $this->actingAs($admin)->put("/categories/{$cat->id}", ['name' => 'Pagnes wax']);
        $this->actingAs($admin)->delete("/categories/{$cat->id}");

        $logs = \App\Models\ActivityLog::orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame('Aïcha Admin', $logs[0]->user_name);
        $this->assertSame(['old' => 'Pagnes', 'new' => 'Pagnes wax'], $logs[1]->changes['name']);

        $this->actingAs($super)->get('/journal')->assertOk()->assertSee('Aïcha Admin')->assertSee('Pagnes wax');
        $this->actingAs($super)->get('/journal?jour='.now()->toDateString().'&action=deleted')->assertOk()->assertSee('Suppression');
        $this->actingAs($super)->get('/')->assertOk()->assertSee('Activité récente');
        $this->actingAs($admin)->get('/journal')->assertForbidden();
        $this->actingAs($admin)->get('/')->assertDontSee('Activité récente');

        // un changement de mot de passe n'apparaît jamais en clair
        $this->actingAs($super)->put("/utilisateurs/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'admin', 'is_active' => 1, 'password' => 'NouveauPass1', 'password_confirmation' => 'NouveauPass1']);
        $this->assertStringNotContainsString('NouveauPass1', \App\Models\ActivityLog::latest('id')->first()->toJson());
    }

    public function test_admin_creates_product_with_and_without_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = $this->user('admin');
        $cat = \App\Models\Category::create(['name' => 'Robes']);

        $this->actingAs($admin)->post('/produits', [
            'name' => 'Robe simple', 'category_id' => $cat->id, 'purchase_price' => '', 'price' => 15000, 'quantity' => 4, 'alert_quantity' => 2,
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/produits', [
            'name' => 'Robe photo', 'reference' => 'ROB-1', 'purchase_price' => 9000, 'price' => 20000, 'quantity' => 3, 'alert_quantity' => 1,
            'image' => \Illuminate\Http\UploadedFile::fake()->image('robe.jpg', 600, 600),
        ])->assertRedirect(route('products.index'))->assertSessionHasNoErrors();

        $p = Product::where('name', 'Robe photo')->firstOrFail();
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($p->image);
        $this->assertSame(2, Product::count());
        $this->assertSame(2, \App\Models\ActivityLog::where('subject_type', 'Product')->count());
    }

    public function test_fixed_expense_period(): void
    {
        FixedExpense::create(['label' => 'Ancien loyer', 'amount' => 100, 'start_date' => '2026-01-01', 'end_date' => '2026-03-31']);
        $this->assertSame(1, FixedExpense::forMonth(\Carbon\Carbon::create(2026, 3, 1))->count());
        $this->assertSame(0, FixedExpense::forMonth(\Carbon\Carbon::create(2026, 4, 1))->count());
    }

    /** Chaque formulaire, champs facultatifs laissés vides (le navigateur envoie ""). */
    public function test_forms_accept_empty_optional_fields(): void
    {
        $super = $this->user('super_admin');
        $p = Product::create(['name' => 'Pagne', 'price' => 5000, 'quantity' => 10, 'alert_quantity' => 1]);
        $today = now()->toDateString();
        $ok = fn ($r) => $r->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($super);
        $ok($this->post('/categories', ['name' => 'Divers', 'description' => '']));
        $ok($this->post('/produits', ['name' => 'Ceinture', 'reference' => '', 'category_id' => '', 'description' => '',
            'purchase_price' => '', 'price' => 2000, 'quantity' => 1, 'alert_quantity' => 0]));
        $ok($this->post('/achats', ['date' => $today, 'product_id' => $p->id, 'label' => '', 'client_name' => '',
            'client_phone' => '', 'quantity' => 1, 'unit_price' => 5000, 'payment_mode' => 'especes', 'due_date' => '', 'note' => '']));
        $ok($this->post('/achats', ['date' => $today, 'product_id' => '', 'label' => 'Retouche', 'client_name' => '',
            'client_phone' => '', 'quantity' => 1, 'unit_price' => 1000, 'payment_mode' => 'mobile_money', 'due_date' => '', 'note' => '']));
        $ok($this->post('/depenses', ['date' => $today, 'label' => 'Transport', 'category' => '', 'amount' => 500, 'note' => '']));
        $ok($this->post('/depenses-fixes', ['label' => 'Loyer', 'category' => '', 'amount' => 50000, 'due_day' => '',
            'start_date' => now()->format('Y-m'), 'end_date' => '', 'note' => '']));
        $ok($this->post('/epargne', ['date' => $today, 'type' => 'depot', 'amount' => 1000, 'note' => '']));
        $ok($this->post('/credits', ['date' => $today, 'client_name' => 'Awa', 'client_phone' => '', 'due_date' => '', 'lines' => [
            ['product_id' => $p->id, 'label' => '', 'quantity' => 1, 'unit_price' => 5000],
            ['product_id' => '', 'label' => 'Foulard', 'quantity' => 2, 'unit_price' => 1000],
        ]]));
        $credit = Credit::latest('id')->first();
        $ok($this->post("/credits/{$credit->id}/paiements", ['date' => $today, 'amount' => 1000, 'payment_method' => 'especes', 'note' => '']));

        $ok($this->post('/utilisateurs', ['name' => 'Kadi', 'email' => 'kadi@example.com', 'role' => 'viewer',
            'password' => 'secret1234', 'password_confirmation' => 'secret1234']));
        $kadi = User::where('email', 'kadi@example.com')->first();
        $hash = $kadi->password;
        $ok($this->put("/utilisateurs/{$kadi->id}", ['name' => 'Kadi B', 'email' => 'kadi@example.com', 'role' => 'admin',
            'password' => '', 'password_confirmation' => '']));
        $this->assertSame($hash, $kadi->fresh()->password, 'mot de passe vide = inchangé');
        $ok($this->put('/profil', ['name' => 'Patronne', 'email' => $super->email,
            'current_password' => '', 'password' => '', 'password_confirmation' => '']));

        $this->assertSame(7000.0, (float) $credit->fresh()->amount);
        $this->assertSame(2, Purchase::where('payment_mode', '!=', 'credit')->count());
    }

    public function test_services_have_no_stock(): void
    {
        $this->seed(\Database\Seeders\ServicesSeeder::class);
        $this->seed(\Database\Seeders\ServicesSeeder::class); // relancé : pas de doublon
        $this->assertSame(11, Product::where('is_service', true)->count());
        $this->assertSame(0, Product::lowStock()->count(), 'un service ne déclenche pas d\'alerte');

        $copie = Product::where('name', 'Photocopie noir & blanc')->first();
        $this->assertSame(25.0, (float) $copie->price);
        $admin = $this->user('admin');
        $today = now()->toDateString();

        // Vente de 40 photocopies alors que le "stock" est à 0, prix modifié au passage
        $this->actingAs($admin)->post('/achats', ['date' => $today, 'product_id' => $copie->id, 'quantity' => 40,
            'unit_price' => 25, 'payment_mode' => 'especes'])->assertSessionHasNoErrors();
        $this->assertSame(1000.0, (float) Purchase::latest('id')->first()->total);
        $this->assertSame(0, $copie->fresh()->quantity);

        // Crédit avec un service, puis suppression : le stock du service reste à 0
        $this->post('/credits', ['date' => $today, 'client_name' => 'Ali', 'lines' => [
            ['product_id' => $copie->id, 'quantity' => 10, 'unit_price' => 25],
        ]])->assertSessionHasNoErrors();
        $this->delete('/credits/'.Credit::latest('id')->first()->id)->assertSessionHasNoErrors();
        $this->assertSame(0, $copie->fresh()->quantity);

        // Modifier le prix d'un service
        $this->put("/produits/{$copie->id}", ['name' => $copie->name, 'price' => 30, 'is_service' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertSame(30.0, (float) $copie->fresh()->price);
        $this->assertTrue($copie->fresh()->is_service);

        // Un article classique reste soumis au stock
        $sac = Product::create(['name' => 'Sac', 'price' => 8000, 'quantity' => 1, 'alert_quantity' => 0]);
        $this->post('/achats', ['date' => $today, 'product_id' => $sac->id, 'quantity' => 2, 'unit_price' => 8000,
            'payment_mode' => 'especes'])->assertSessionHasErrors('quantity');

        $this->get('/produits?stock=services')->assertOk()->assertSee('Photocopie couleur')->assertDontSee('Sac');
        $this->get("/produits/{$copie->id}")->assertOk()->assertSee('Service (pas de stock)');
        $this->get('/achats/create')->assertOk()->assertSee('Reliure (service)');
    }
}
