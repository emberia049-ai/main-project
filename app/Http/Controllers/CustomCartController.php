<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Carrier;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Cart;
use App\Models\Country;
use App\Models\ProductSellerMap;
use App\Services\CustomerCheckout;
use Auth;
use Illuminate\Validation\ValidationException;
use App\Utility\CartUtility;
use Session;
use Cookie;

class CustomCartController extends Controller
{
    public function getCart()
    {
        return response()->json(['cart' => $this->getCartData()]);
    }
    public function clearCart(Request $request){
    
        $userId = Auth::id();
       
        Cart::where('user_id', $userId)->delete();

        return response()->json([
            'success' => true,
            'cart' => $this->getCartData(),
        ]);
    
    }
    public function addToCart(Request $request)
    {
        $productId = $request->product_id;
        $skinCode = $request->skin_code;  // Skin code to uniquely identify variations
        $variation = (string) $request->input('variation', '');
        $userId = Auth::id() ?? null;
        $tempUserId = session('temp_user_id');
        session(['guest_cart_id' => $tempUserId]);

        $product = Product::with('stocks')->find($productId);
        if (!$product) {
            return response()->json(['error' => true, 'message' => 'Product not found.'], 404);
        }

        $checkout = app(CustomerCheckout::class);
        try {
            $quantity = $checkout->assertQuantity($request->input('quantity', 1));
            $sellerMap = $checkout->assertPurchasable($product, $this->resolveSellerMap($skinCode));
        } catch (ValidationException $exception) {
            return $this->cartError($request, $exception);
        }

        // Check if the same product with the same skin code exists
        $cartItem = Cart::where('product_id', $productId)
            ->where('skin_code', $skinCode)
            ->where('variation', $variation)
            ->where(function ($query) use ($userId, $tempUserId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('temp_user_id', $tempUserId);
                }
            })->first();
    
        $new_qty = $cartItem ?  $cartItem->quantity + $quantity : $quantity ;
        try {
            $checkout->assertStock($product, $sellerMap, (int) $new_qty, $variation);
        } catch (ValidationException $exception) {
            return $this->cartError($request, $exception);
        }
        $unitPrice = $this->unitPriceRupees($product, $sellerMap);
        if ($cartItem) {
            $cartItem->quantity += $quantity;
            $cartItem->price = $unitPrice;
            $cartItem->save();
        
        } else {
            // Build cart data with only the columns we have values for
            // Database has NOT NULL constraints on several columns
            $cartData = [
                'product_id' => $product->id,
                'skin_code' => $skinCode,  // Store unique skin code
                'variation' => $variation,
                'user_id' => $userId,
                'temp_user_id' => $tempUserId,
                'price' => $unitPrice,
                'quantity' => $quantity,
                'status' => 'active',
                'owner_id' => $userId ?? null,
            ];
            
            // Set address_id if user has an address
            $userAddress = $userId ? Address::where('user_id', $userId)->first() : null;
            if ($userAddress) {
                $cartData['address_id'] = $userAddress->id;
            }
            
            Cart::create($cartData);
        }
    
        return response()->json([
            'success' => true,
            'cart' => $this->getCartData(),
        ]);
    }
    

    public function removeFromCart(Request $request)
    {
        $id = $request->id;
        $userId = Auth::id();
        $tempUserId = session('temp_user_id');

        $deleted = Cart::where('id', $id)
            ->where(function ($query) use ($userId, $tempUserId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('temp_user_id', $tempUserId);
                }
            })->delete();
        if (!$deleted) {
            if (!$request->expectsJson() && !$request->ajax()) {
                abort(404);
            }

            return response()->json(['success' => false, 'message' => 'Item not found in cart.'], 404);
        }

        if (!$request->expectsJson() && !$request->ajax()) {
            return redirect()->back()->with('success', 'Item removed.');
        }

        return response()->json([
            'success' => true,
            'cart' => $this->getCartData(),
        ]);
    }
    public function updateCart(Request $request)
    {
        $id = $request->id;
        $userId = Auth::id();
        $tempUserId = session('temp_user_id');
    
        $cartItem = Cart::where('id', $id)
            ->where(function ($query) use ($userId, $tempUserId) {
                if ($userId) {
                    $query->where('user_id', $userId);
                } else {
                    $query->where('temp_user_id', $tempUserId);
                }
            })->first();
    
        if ($cartItem) {
            $product = Product::with('stocks')->find($cartItem->product_id);
            $checkout = app(CustomerCheckout::class);
            try {
                $quantity = $checkout->assertQuantity($request->quantity);
                $sellerMap = $checkout->assertPurchasable($product, $this->resolveSellerMap($cartItem->skin_code));
                $checkout->assertStock($product, $sellerMap, $quantity, (string) ($cartItem->variation ?? ''));
            } catch (ValidationException $exception) {
                return $this->cartError($request, $exception);
            }
            $cartItem->quantity = $quantity;
            if ($product) {
                $cartItem->price = $this->unitPriceRupees($product, $sellerMap);
            }
            $cartItem->save();
        } else {
            if (!$request->expectsJson() && !$request->ajax()) {
                abort(404);
            }
            return response()->json([
                'success' => false,
                'message' => 'Item not found in cart.'
            ], 404);
        }
    
        if (!$request->expectsJson() && !$request->ajax()) {
            return redirect()->back()->with('success', 'Cart updated.');
        }

        return response()->json([
            'success' => true,
            'cart' => $this->getCartData(),
        ]);
    }
    
    private function getCartData()
    {
        $userId = Auth::id();
        $tempUserId = session('temp_user_id');
    
        $cartItems = Cart::where(function ($query) use ($userId, $tempUserId) {
            if ($userId) {
                $query->where('user_id', $userId);
            } else {
                $query->where('temp_user_id', $tempUserId);
            }
        })->get();
    
        $total = 0;
        $subtotal = 0;
        $items_discount = 0;
        $categoryIds = [];
        foreach ($cartItems as $key => $item) {

            $qty = $item->quantity;
            $product = Product::with('thumbnail')->select(
                'id',
                'name',
                'unit_price',
                'discount',
                'discount_type',
                'category_id',
                'user_id',
                'thumbnail_img'
            )->find($item->product_id);
            $sellerMap = $this->resolveSellerMap($item->skin_code);
            $unitPrice = $product ? $this->unitPriceRupees($product, $sellerMap) : 0.0;
            $usesMapPrice = $sellerMap !== null && $sellerMap->customerUnitPriceRupees() !== null;
            $item_total = $qty * $unitPrice;
            $item->subtotal = format_price($item_total);
            $total += $item_total;
            $items_subtotal = $item_total;
            $subtotal += $items_subtotal;
            if (!$usesMapPrice && $product && discount_in_percentage($product) > 0) {
                $base = home_base_price($product, false);
                $discounted = home_discounted_base_price($product, false);
                $items_discount += ($qty * ($base - $discounted));
            }
            
            
            // Initialize ret as an object or array depending on your structure
            $ret = new \stdClass();  // Use stdClass if it's an object

            // Assign necessary values to $ret
            $ret->id = $item->id;
            $ret->product_id = $product->id;
            $ret->name = $product->name;
            $ret->price = format_price($unitPrice);
            $ret->price_int = $unitPrice;
            $ret->image = $product->thumbnail ? my_asset($product->thumbnail->file_name) : static_asset('assets/img/placeholder.jpg');
            $ret->quantity = $qty;
            $ret->variation = (string) ($item->variation ?? '');
            if ($usesMapPrice) {
                $ret->discounted_price = format_price($unitPrice);
                $ret->discounted_price_int = $unitPrice;
                $ret->discount = false;
                $ret->discounted_percentage = 0;
            } else {
                $ret->discounted_price = home_discounted_base_price($product);
                $ret->discounted_price_int = home_discounted_base_price($product, false);
                $ret->discount = discount_in_percentage($product) > 0;
                $ret->discounted_percentage = discount_in_percentage($product);
            }
            $ret->subtotal = format_price($items_subtotal);
            $ret->user_id = $userId;
            $ret->temp_user_id = $tempUserId;
            $ret->product_skin = get_product_seller_map_skin($product);
            

            // You can then add it to your $item array like this
            $cartItems[$key] = new \stdClass();
            $cartItems[$key]  = $ret;

            


            $categoryIds[] = $product->category_id;
    
        }
        // Initialize an empty collection for suggested products
        $suggestedProducts = collect();

        if(count($cartItems) > 0){
            // Remove duplicate category IDs
            $categoryIds = array_unique($categoryIds);

            

            // Calculate how many products to fetch per category (even distribution)
            $productsPerCategory = floor(10 / count($categoryIds));

            // Fetch products from each category
            foreach ($categoryIds as $categoryId) {
                $categoryProducts = Product::where('category_id', $categoryId)
                // ->whereNotIn('id', $cartItems->pluck('product_id')) // Exclude products already in the cart
                ->take($productsPerCategory) // Limit number of products per category
                ->get();
                
                // Merge fetched products into the suggestions collection
                $suggestedProducts = $suggestedProducts->merge($categoryProducts);

                // Break if we've already fetched 10 or more products
                if ($suggestedProducts->count() >= 10) {
                    break;
                }
            }
            // Ensure no more than 10 products are suggested
            $suggestedProducts = $suggestedProducts->take(10);


            foreach ($suggestedProducts as $key => $item) {

                $qty = $item->quantity;
                $product = Product::with('thumbnail')->select(
                    'id',
                    'name',
                    'unit_price',
                    'discount',
                    'discount_type',
                    'category_id',
                    'user_id',
                    'thumbnail_img'
                )->find($item->id);
                $item_total = discount_in_percentage($product) > 0 ? ($qty * home_discounted_base_price($product, false)) : ($qty * home_base_price($product, false));
                $item->subtotal = format_price($item_total);
                $total += $item_total;
                $items_subtotal = $qty * home_base_price($product, false);
                $subtotal += $items_subtotal;
                $discount_amount = discount_in_percentage($product) > 0 ? home_base_price($product, false) - home_discounted_base_price($product, false) : 0;
                $items_discount += ($qty * $discount_amount);
                
                
              // Initialize ret as an object or array depending on your structure
                $ret = new \stdClass();  // Use stdClass if it's an object

                // Assign necessary values to $ret
                $ret->id = $item->id;
                $ret->product_id = $product->id;
                $ret->name = $product->name;
                $ret->price = home_base_price($product);
                $ret->price_int = home_base_price($product, false);
                $ret->image = $product->thumbnail ? my_asset($product->thumbnail->file_name) : static_asset('assets/img/placeholder.jpg');
                $ret->quantity = $qty;
                $ret->discounted_price = home_discounted_base_price($product);
                $ret->discounted_price_int = home_discounted_base_price($product, false);
                $ret->subtotal = format_price($items_subtotal);
                $ret->discount = discount_in_percentage($product) > 0;
                $ret->discounted_percentage = discount_in_percentage($product);
                $ret->user_id = $userId;
                $ret->temp_user_id = $tempUserId;
                $ret->product_skin = get_product_seller_map_skin($product);
               

                // You can then add it to your $item array like this
                $suggestedProducts[$key] = new \stdClass();
                $suggestedProducts[$key]  = $ret;  // Add ret to the array, $item will hold all products for suggestions
                    // dd($ret);

            }
        }

        return [
            'items' => $cartItems,
            'total' => format_price($total),
            'subtotal' => format_price($subtotal),
            'items_discount' => format_price($items_discount),
            'suggested_products' => $suggestedProducts
        ];
    }

    private function resolveSellerMap(?string $skinCode): ?ProductSellerMap
    {
        if ($skinCode === null || $skinCode === '') {
            return null;
        }

        return ProductSellerMap::resolveByCartSkin($skinCode);
    }

    private function unitPriceRupees(Product $product, ?ProductSellerMap $map): float
    {
        if ($map !== null) {
            $store = $map->customerUnitPriceRupees();
            if ($store !== null) {
                return (float) $store;
            }
        }

        if (discount_in_percentage($product) > 0) {
            return (float) home_discounted_base_price($product, false);
        }

        return (float) home_base_price($product, false);
    }

    private function cartError(Request $request, ValidationException $exception)
    {
        $message = collect($exception->errors())->flatten()->first();
        if (!$request->expectsJson() && !$request->ajax()) {
            return redirect()->back()->withErrors($exception->errors())->with('error', $message);
        }

        return response()->json([
            'error' => true,
            'message' => $message,
        ], 422);
    }
    
}
