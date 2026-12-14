<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->q.'%')
                ->orWhere('reference', 'like', '%'.$request->q.'%')))
            ->when($request->filled('categorie'), fn ($q) => $q->where('category_id', $request->categorie))
            ->when($request->stock === 'faible', fn ($q) => $q->lowStock())
            ->when($request->stock === 'services', fn ($q) => $q->where('is_service', true))
            ->when($request->stock === 'articles', fn ($q) => $q->where('is_service', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'stats' => [
                'count' => Product::count(),
                'units' => (int) Product::sum('quantity'),
                'value' => (float) Product::selectRaw('COALESCE(SUM(price * quantity),0) as v')->value('v'),
                'low' => Product::lowStock()->count(),
            ],
        ]);
    }

    public function show(Product $product)
    {
        $product->load('category');

        return view('products.show', [
            'product' => $product,
            'purchases' => $product->purchases()->latest('date')->limit(20)->get(),
            'soldQty' => (int) $product->purchases()->sum('quantity'),
            'soldTotal' => (float) $product->purchases()->sum('total'),
        ]);
    }

    public function create(Request $request)
    {
        return view('products.form', [
            'product' => new Product(['category_id' => $request->query('categorie'), 'alert_quantity' => 2]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('produits', 'public');
        }
        Product::create($data);

        return redirect()->route('products.index')->with('success', 'Produit ajouté au catalogue.');
    }

    public function edit(Product $product)
    {
        return view('products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('produits', 'public');
        } elseif ($request->boolean('remove_image') && $product->image) {
            Storage::disk('public')->delete($product->image);
            $data['image'] = null;
        }
        $product->update($data);

        return redirect()->route('products.show', $product)->with('success', 'Produit modifié.');
    }

    public function destroy(Product $product)
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produit supprimé (l\'historique des achats est conservé).');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:100', Rule::unique('products')->ignore($product?->id)],
            'category_id' => ['nullable', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_service' => ['boolean'],
            'quantity' => ['exclude_if:is_service,1', 'required', 'integer', 'min:0'],
            'alert_quantity' => ['exclude_if:is_service,1', 'required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);
        $data['purchase_price'] ??= 0; // champ facultatif : vide = 0
        $data['is_service'] = $request->boolean('is_service');
        if ($data['is_service']) {
            $data['quantity'] = 0; // un service n'a pas de stock
            $data['alert_quantity'] = 0;
        }

        return $data;
    }
}
