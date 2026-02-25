<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\BasketComposition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BasketController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'includedProducts'])
            ->whereHas('category', function($q) {
                $q->whereIn('name', ['PANIER_STANDARD', 'PANIER_COMPLET']);
            });

        // Filtres
        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->has('type')) {
            $query->whereHas('category', function($q) use ($request) {
                $q->where('name', $request->type === 'standard' ? 'PANIER_STANDARD' : 'PANIER_COMPLET');
            });
        }

        $baskets = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.baskets.index', compact('baskets'));
    }

    public function create(Request $request)
    {
        $type = $request->get('type', 'standard');
        
        // Récupérer la catégorie correspondante
        $category = Category::where('name', $type === 'standard' ? 'PANIER_STANDARD' : 'PANIER_COMPLET')->first();
        
        if (!$category) {
            return redirect()->route('admin.baskets.index')
                ->with('error', 'Catégorie non trouvée. Veuillez d\'abord créer les catégories PANIER_STANDARD et PANIER_COMPLET.');
        }

        // Récupérer tous les produits qui ne sont pas des paniers
        $products = Product::whereDoesntHave('category', function($q) {
            $q->whereIn('name', ['PANIER_STANDARD', 'PANIER_COMPLET']);
        })->orderBy('name')->get();

        return view('admin.baskets.create-edit', [
            'isEdit' => false,
            'type' => $type,
            'category' => $category,
            'products' => $products,
            'basket' => new Product()
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'subtitle' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'weight_kg' => 'nullable|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'illustration' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.weight_kg' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            // Traiter l'image
            $imagePath = null;
            if ($request->hasFile('illustration')) {
                $image = $request->file('illustration');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->move(public_path('uploads'), $imageName);
                $imagePath = $imageName;
            }

            // Créer le panier
            $basket = Product::create([
                'name' => $request->name,
                'subtitle' => $request->subtitle,
                'description' => $request->description,
                'price' => $request->price,
                'weight_kg' => $request->weight_kg ?? 1,
                'category_id' => $request->category_id,
                'illustration' => $imagePath,
                'slug' => \Str::slug($request->name),
            ]);

            // Ajouter les produits inclus
            foreach ($request->products as $productData) {
                BasketComposition::create([
                    'basket_product_id' => $basket->id,
                    'included_product_id' => $productData['product_id'],
                    'quantity' => $productData['quantity'],
                    'weight_kg' => $productData['weight_kg'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.baskets.index')
                ->with('success', 'Panier créé avec succès!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Erreur lors de la création du panier: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit(Product $basket)
    {
        // Vérifier que c'est bien un panier
        if (!in_array($basket->category->name, ['PANIER_STANDARD', 'PANIER_COMPLET'])) {
            return redirect()->route('admin.baskets.index')
                ->with('error', 'Ce produit n\'est pas un panier');
        }

        // Récupérer tous les produits qui ne sont pas des paniers
        $products = Product::whereDoesntHave('category', function($q) {
            $q->whereIn('name', ['PANIER_STANDARD', 'PANIER_COMPLET']);
        })->orderBy('name')->get();

        $type = $basket->category->name === 'PANIER_STANDARD' ? 'standard' : 'complet';

        return view('admin.baskets.create-edit', [
            'isEdit' => true,
            'type' => $type,
            'category' => $basket->category,
            'products' => $products,
            'basket' => $basket->load('includedProducts')
        ]);
    }

    public function update(Request $request, Product $basket)
    {
        // Vérifier que c'est bien un panier
        if (!in_array($basket->category->name, ['PANIER_STANDARD', 'PANIER_COMPLET'])) {
            return redirect()->route('admin.baskets.index')
                ->with('error', 'Ce produit n\'est pas un panier');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'subtitle' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'weight_kg' => 'nullable|numeric|min:0',
            'illustration' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.weight_kg' => 'nullable|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            // Mettre à jour le panier
            $basket->update([
                'name' => $request->name,
                'subtitle' => $request->subtitle,
                'description' => $request->description,
                'price' => $request->price,
                'weight_kg' => $request->weight_kg ?? $basket->weight_kg,
                'slug' => \Str::slug($request->name),
            ]);

            // Gérer la nouvelle image
            if ($request->hasFile('illustration')) {
                // Supprimer l'ancienne image si elle existe
                if ($basket->illustration && file_exists(public_path('uploads/' . $basket->illustration))) {
                    unlink(public_path('uploads/' . $basket->illustration));
                }
                
                $image = $request->file('illustration');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->move(public_path('uploads'), $imageName);
                $basket->illustration = $imageName;
                $basket->save();
            }

            // Supprimer les anciennes compositions
            BasketComposition::where('basket_product_id', $basket->id)->delete();

            // Ajouter les nouvelles compositions
            foreach ($request->products as $productData) {
                BasketComposition::create([
                    'basket_product_id' => $basket->id,
                    'included_product_id' => $productData['product_id'],
                    'quantity' => $productData['quantity'],
                    'weight_kg' => $productData['weight_kg'] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.baskets.index')
                ->with('success', 'Panier mis à jour avec succès!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Erreur lors de la mise à jour du panier: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy(Product $basket)
    {
        // Vérifier que c'est bien un panier
        if (!in_array($basket->category->name, ['PANIER_STANDARD', 'PANIER_COMPLET'])) {
            return redirect()->route('admin.baskets.index')
                ->with('error', 'Ce produit n\'est pas un panier');
        }

        DB::beginTransaction();

        try {
            // Supprimer l'image
            if ($basket->illustration && file_exists(public_path('uploads/' . $basket->illustration))) {
                unlink(public_path('uploads/' . $basket->illustration));
            }

            // Supprimer les compositions
            BasketComposition::where('basket_product_id', $basket->id)->delete();

            // Supprimer le panier
            $basket->delete();

            DB::commit();

            return redirect()->route('admin.baskets.index')
                ->with('success', 'Panier supprimé avec succès!');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('admin.baskets.index')
                ->with('error', 'Erreur lors de la suppression du panier: ' . $e->getMessage());
        }
    }

    public function getComposition(Product $basket)
    {
        // Vérifier que c'est bien un panier
        if (!in_array($basket->category->name, ['PANIER_STANDARD', 'PANIER_COMPLET'])) {
            return response()->json([
                'success' => false,
                'message' => 'Ce produit n\'est pas un panier'
            ], 400);
        }

        $basket->load(['includedProducts' => function($query) {
            $query->with(['category']);
        }]);

        $composition = $basket->includedProducts->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'illustration' => $product->illustration,
                'price' => $product->price,
                'quantity' => $product->pivot->quantity,
                'weight_kg' => $product->pivot->weight_kg,
                'subtotal' => $product->price * $product->pivot->quantity,
            ];
        });

        $totalCalculated = $composition->sum('subtotal');

        return response()->json([
            'success' => true,
            'basket' => [
                'id' => $basket->id,
                'name' => $basket->name,
                'price' => $basket->price,
            ],
            'composition' => $composition,
            'summary' => [
                'calculated_total' => $totalCalculated,
                'savings' => $basket->price - $totalCalculated,
            ]
        ]);
    }
}