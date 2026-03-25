<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CartController extends Controller
{
    /**
     * Get or create cart for user
     */
    private function getOrCreateCart($userId)
    {
        return Cart::firstOrCreate(
            ['user_id' => $userId]
        );
    }

    /**
     * Get user's cart with items
     */
    public function index(Request $request)
    {
        $userId = $request->input('user_id');
        
        if (!$userId) {
            return response()->json(['message' => 'user_id required'], 400);
        }

        $cart = $this->getOrCreateCart($userId);
        $items = $cart->items()->get();

        return response()->json([
            'cart_id' => $cart->id,
            'items' => $items,
        ]);
    }

    /**
     * Add item to cart
     */
    public function addItem(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'product_id' => 'required|integer',
            'quantity' => 'integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cart = $this->getOrCreateCart($request->user_id);
        $quantity = $request->quantity ?? 1;

        // Check if item already exists
        $existingItem = CartItem::where('cart_id', $cart->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($existingItem) {
            $existingItem->quantity += $quantity;
            $existingItem->save();
            $item = $existingItem;
        } else {
            $item = CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $request->product_id,
                'quantity' => $quantity,
            ]);
        }

        return response()->json($item, 201);
    }

    /**
     * Update item quantity
     */
    public function updateItem(Request $request, $itemId)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $item = CartItem::find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $item->quantity = $request->quantity;
        $item->save();

        return response()->json($item);
    }

    /**
     * Remove item from cart
     */
    public function removeItem($itemId)
    {
        $item = CartItem::find($itemId);

        if (!$item) {
            return response()->json(['message' => 'Item not found'], 404);
        }

        $item->delete();

        return response()->json(['message' => 'Item removed']);
    }

    /**
     * Clear entire cart
     */
    public function clear(Request $request)
    {
        $userId = $request->input('user_id');
        
        if (!$userId) {
            return response()->json(['message' => 'user_id required'], 400);
        }

        $cart = Cart::where('user_id', $userId)->first();

        if ($cart) {
            CartItem::where('cart_id', $cart->id)->delete();
        }

        return response()->json(['message' => 'Cart cleared']);
    }
}
