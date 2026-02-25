<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'region']);

        // Recherche
        if ($request->has('search') && $request->search) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
        }

        // Filtre par catégorie
        if ($request->has('category_id') && $request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Filtre par région
        if ($request->has('region_id') && $request->region_id) {
            $query->where('region_id', $request->region_id);
        }

        // Tri
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $perPage = $request->get('per_page', 15);
        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    public function show($id)
    {
        $product = Product::with(['category', 'region'])->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        // Vérifier si c'est un panier (catégorie PANIER_STANDARD ou PANIER_COMPLET)
        $isBasket = in_array($product->category->name ?? '', ['PANIER_STANDARD', 'PANIER_COMPLET']);
        
        if ($isBasket) {
            // Charger les produits inclus avec leurs détails
            $product->load(['includedProducts' => function($query) {
                $query->with(['category', 'region']);
            }]);

            // Calculer les détails de composition
            $composition = $product->includedProducts->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'slug' => $item->slug,
                    'illustration' => $item->illustration,
                    'price' => $item->price,
                    'category' => $item->category,
                    'region' => $item->region,
                    'quantity' => $item->pivot->quantity,
                    'weight_kg' => $item->pivot->weight_kg,
                    'subtotal' => $item->price * $item->pivot->quantity,
                ];
            });

            $totalCalculated = $composition->sum('subtotal');
            $totalItems = $composition->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'product' => $product,
                    'is_basket' => true,
                    'basket_type' => $product->category->name,
                    'composition' => $composition,
                    'composition_summary' => [
                        'total_items' => $totalItems,
                        'calculated_total' => $totalCalculated,
                        'display_price' => $product->price,
                        'price_difference' => $product->price - $totalCalculated,
                    ]
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product' => $product,
                'is_basket' => false
            ]
        ]);
    }

    public function showBySlug($slug)
    {
        $product = Product::with(['category', 'region'])->where('slug', $slug)->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        // Vérifier si c'est un panier
        $isBasket = in_array($product->category->name ?? '', ['PANIER_STANDARD', 'PANIER_COMPLET']);
        
        if ($isBasket) {
            $product->load(['includedProducts' => function($query) {
                $query->with(['category', 'region']);
            }]);

            $composition = $product->includedProducts->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'slug' => $item->slug,
                    'illustration' => $item->illustration,
                    'price' => $item->price,
                    'quantity' => $item->pivot->quantity,
                    'subtotal' => $item->price * $item->pivot->quantity,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'product' => $product,
                    'is_basket' => true,
                    'basket_type' => $product->category->name,
                    'composition' => $composition
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product' => $product,
                'is_basket' => false
            ]
        ]);
    }

    public function search($query)
    {
        $products = Product::with(['category', 'region'])
                          ->where('name', 'like', '%' . $query . '%')
                          ->orWhere('description', 'like', '%' . $query . '%')
                          ->orWhere('subtitle', 'like', '%' . $query . '%')
                          ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Obtenir les détails de composition d'un panier
     */
    public function getBasketComposition($id)
    {
        $product = Product::with(['category', 'region'])->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        // Vérifier si c'est un panier
        $isBasket = in_array($product->category->name ?? '', ['PANIER_STANDARD', 'PANIER_COMPLET']);
        
        if (!$isBasket) {
            return response()->json([
                'success' => false,
                'message' => 'Ce produit n\'est pas un panier'
            ], 400);
        }

        $product->load(['includedProducts' => function($query) {
            $query->with(['category', 'region']);
        }]);

        $composition = $product->includedProducts->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'illustration' => $item->illustration,
                'price' => $item->price,
                'category' => $item->category,
                'region' => $item->region,
                'quantity' => $item->pivot->quantity,
                'weight_kg' => $item->pivot->weight_kg,
                'subtotal' => $item->price * $item->pivot->quantity,
            ];
        });

        $totalCalculated = $composition->sum('subtotal');

        return response()->json([
            'success' => true,
            'data' => [
                'basket' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'category' => $product->category->name,
                ],
                'composition' => $composition,
                'summary' => [
                    'total_items' => $composition->count(),
                    'calculated_total' => $totalCalculated,
                    'basket_price' => $product->price,
                    'savings' => $product->price - $totalCalculated,
                ]
            ]
        ]);
    }

    /**
     * Obtenir tous les paniers
     */
    public function getBaskets(Request $request)
    {
        $query = Product::with(['category', 'region'])
            ->whereHas('category', function($q) {
                $q->whereIn('name', ['PANIER_STANDARD', 'PANIER_COMPLET']);
            });

        // Filtrer par type de panier
        if ($request->has('type')) {
            $query->whereHas('category', function($q) use ($request) {
                $q->where('name', $request->type === 'standard' ? 'PANIER_STANDARD' : 'PANIER_COMPLET');
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 12);
        $baskets = $query->paginate($perPage);

        // Charger les produits inclus pour chaque panier
        $baskets->getCollection()->transform(function ($basket) {
            $basket->load(['includedProducts' => function($query) {
                $query->select('products.id', 'products.name', 'products.illustration');
            }]);
            $basket->items_count = $basket->includedProducts->count();
            return $basket;
        });

        return response()->json([
            'success' => true,
            'data' => $baskets
        ]);
    }

    public function rate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::find($id);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        // Ici vous pouvez créer un système de notation
        // Pour l'instant, retourner un message de succès
        return response()->json([
            'success' => true,
            'message' => 'Note enregistrée avec succès'
        ]);
    }

    public function addReview(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'review' => 'required|string|max:1000',
            'rating' => 'required|integer|between:1,5'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $product = Product::find($id);
        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], 404);
        }

        // Ici vous pouvez créer un système d'avis
        return response()->json([
            'success' => true,
            'message' => 'Avis ajouté avec succès'
        ]);
    }
}