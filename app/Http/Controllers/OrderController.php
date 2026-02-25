<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Address;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with(['address', 'orderDetails.product'])
                      ->where('user_id', Auth::id())
                      ->orderBy('created_at', 'desc')
                      ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    public function show($id)
    {
        $order = Order::with(['address', 'orderDetails.product'])
                     ->where('id', $id)
                     ->where('user_id', Auth::id())
                     ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Commande non trouvée'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'address_id' => 'required|exists:addresses,id',
            'type' => 'required|in:individual,collective'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $cart = Session::get("cart.{$request->type}", []);
        if (empty($cart)) {
            return response()->json([
                'success' => false,
                'message' => 'Panier vide'
            ], 400);
        }

        $address = Address::find($request->address_id);
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Adresse invalide'
            ], 400);
        }

        // Créer la commande
        $order = Order::create([
            'user_id' => Auth::id(),
            'address_id' => $address->id,
            'is_paid' => false,
            'created_at' => now()
        ]);

        // Créer les détails de commande
        foreach ($this->getFullCart($cart) as $item) {
            OrderDetail::create([
                'order_id' => $order->id,
                'product_id' => $item['product']->id,
                'illustration' => $item['product']->illustration,
                'quantity' => $item['quantity'],
                'price' => $item['product']->price,
                'total' => $item['product']->price * $item['quantity'] * $item['weight']
            ]);
        }

        // Vider le panier
        Session::forget("cart.{$request->type}");

        return response()->json([
            'success' => true,
            'message' => 'Commande créée avec succès',
            'data' => $order->load(['address', 'orderDetails.product'])
        ], 201);
    }

    private function getFullCart($cart)
    {
        $cartFull = [];
        foreach ($cart as $id => $details) {
            $product = Product::find($id);
            if ($product) {
                $cartFull[] = [
                    'product' => $product,
                    'quantity' => $details['quantity'],
                    'weight' => $details['weight'] ?? 1
                ];
            }
        }
        return $cartFull;
    }
}