<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SharedCart;
use App\Models\SharedCartItem;
use App\Models\SharedCartPayment;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class SharedCartController extends Controller
{
    public function show($token)
    {
        $sharedCart = SharedCart::with(['items.product', 'user'])
                               ->where('token', $token)
                               ->first();

        if (!$sharedCart) {
            return response()->json([
                'success' => false,
                'message' => 'Panier partagé non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $sharedCart
        ]);
    }

    public function share(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous devez être connecté'
            ], 401);
        }

        // Accepter le panier dans la requête
        $cartItems = $request->input('cart_items', []);
        
        if (empty($cartItems)) {
            // Si pas dans la requête, essayer de récupérer de la session
            $cartItems = Session::get('cart.collective', []);
            
            // Convertir le format de session au format attendu
            $formattedItems = [];
            foreach ($cartItems as $productId => $details) {
                $formattedItems[] = [
                    'product_id' => $productId,
                    'quantity' => $details['quantity'],
                    'weight' => $details['weight'] ?? 1
                ];
            }
            $cartItems = $formattedItems;
        }

        if (empty($cartItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Panier collectif vide'
            ], 400);
        }

        // Créer le panier partagé
        $sharedCart = SharedCart::create([
            'user_id' => Auth::id(),
            'is_paid' => false
        ]);

        foreach ($cartItems as $itemData) {
            $product = Product::find($itemData['product_id']);
            if ($product) {
                SharedCartItem::create([
                    'shared_cart_id' => $sharedCart->id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $itemData['quantity'],
                    'remaining_quantity' => $itemData['quantity'],
                    'weight_kg' => $itemData['weight'] ?? 1,
                    'illustration' => $product->illustration,
                    'subtitle' => $product->subtitle,
                    'description' => $product->description
                ]);
            }
        }

        // Vider le panier collectif de la session si présent
        Session::forget('cart.collective');

        return response()->json([
            'success' => true,
            'message' => 'Panier partagé créé',
            'data' => [
                'shared_cart' => $sharedCart->load('items'),
                'share_link' => url("/paniers-collectifs/partage/{$sharedCart->token}"),
                'token' => $sharedCart->token
            ]
        ], 201);
    }

    public function mySharedCarts()
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 401);
        }

        $sharedCarts = SharedCart::with(['items', 'user'])
                                ->where('user_id', Auth::id())
                                ->orderBy('created_at', 'desc')
                                ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $sharedCarts
        ]);
    }

    public function participate(Request $request, $token)
    {
        // Règles de validation SIMPLIFIÉES
        $rules = [
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|min:1',
            'items.*.quantity' => 'required|integer|min:1',
            'payment_method' => 'required|in:cash,card,transfer',
        ];

        // Seulement pour la page partagée (non connecté)
        if (!Auth::check()) {
            $rules['payer_name'] = 'required|string|max:255';
            $rules['payer_email'] = 'required|email|max:255';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        $sharedCart = SharedCart::with('items')->where('token', $token)->first();

        if (!$sharedCart) {
            return response()->json([
                'success' => false,
                'message' => 'Panier partagé non trouvé'
            ], 404);
        }

        if ($sharedCart->is_paid) {
            return response()->json([
                'success' => false,
                'message' => 'Ce panier est déjà entièrement payé'
            ], 400);
        }

        $total = 0;
        $participatedItems = [];

        foreach ($request->items as $itemData) {
            // Recherche SIMPLE : l'ID envoyé doit être l'ID de l'item du panier partagé
            $item = $sharedCart->items->find($itemData['id']);
            
            if (!$item) {
                return response()->json([
                    'success' => false,
                    'message' => "L'article avec l'ID {$itemData['id']} n'existe pas dans ce panier partagé"
                ], 422);
            }

            if ($item->remaining_quantity < $itemData['quantity']) {
                return response()->json([
                    'success' => false,
                    'message' => "Quantité indisponible pour l'article {$item->name}. Quantité restante: {$item->remaining_quantity}"
                ], 400);
            }

            // Préparer les données du paiement
            $paymentData = [
                'cart_item_id' => $item->id,
                'quantity' => $itemData['quantity'],
                'payment_method' => $request->payment_method,
            ];

            // Pour les utilisateurs connectés, utiliser leurs infos
            if (Auth::check()) {
                $paymentData['user_id'] = Auth::id();
                $paymentData['payer_name'] = Auth::user()->name;
                $paymentData['payer_email'] = Auth::user()->email;
            } else {
                // Pour les invités, utiliser les infos fournies
                $paymentData['payer_name'] = $request->payer_name;
                $paymentData['payer_email'] = $request->payer_email;
            }

            // Enregistrer la participation
            SharedCartPayment::create($paymentData);

            // Mettre à jour la quantité restante
            $item->remaining_quantity -= $itemData['quantity'];
            $item->save();

            $itemTotal = $item->price * $itemData['quantity'];
            $total += $itemTotal;

            $participatedItems[] = [
                'item_id' => $item->id,
                'name' => $item->name,
                'quantity' => $itemData['quantity'],
                'price' => $item->price,
                'total' => $itemTotal
            ];
        }

        // Supprimer les items complètement achetés
        $sharedCart->items()->where('remaining_quantity', '<=', 0)->delete();

        // Vérifier si le panier est complètement acheté
        $remainingItems = $sharedCart->items()->count();
        if ($remainingItems === 0) {
            $sharedCart->update(['is_paid' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Participation enregistrée avec succès',
            'data' => [
                'total' => $total,
                'payment_method' => $request->payment_method,
                'participated_items' => $participatedItems,
                'shared_cart' => $sharedCart->fresh(['items', 'user']),
                'is_paid' => $sharedCart->is_paid
            ]
        ]);
    }

    public function destroy($id)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Non autorisé'
            ], 401);
        }

        $sharedCart = SharedCart::where('id', $id)
                               ->where('user_id', Auth::id())
                               ->first();

        if (!$sharedCart) {
            return response()->json([
                'success' => false,
                'message' => 'Panier partagé non trouvé'
            ], 404);
        }

        $sharedCart->delete();

        return response()->json([
            'success' => true,
            'message' => 'Panier partagé supprimé avec succès'
        ]);
    }
}