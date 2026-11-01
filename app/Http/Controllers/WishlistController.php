<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Illuminate\Http\Request;
use Auth;
use App\Models\Wishlist;

class WishlistController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $wishlists = get_wishlists()->paginate(15);
        return Inertia::render('Storefront/Wishlist/Index', $this->wishlistProps($wishlists));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if(Auth::check()){
            $wishlist = Wishlist::where('user_id', Auth::user()->id)->where('product_id', $request->id)->first();
            if($wishlist == null){
                $wishlist = new Wishlist;
                $wishlist->user_id = Auth::user()->id;
                $wishlist->product_id = $request->id;
                $wishlist->save();
            }
            return view('frontend.partials.wishlist');
        }
        return 0;
    }

    public function remove(Request $request)
    {
        $wishlist = Wishlist::findOrFail($request->id);
        if($wishlist!=null){
            if(Wishlist::destroy($request->id)){
                return view('frontend.partials.wishlist');
            }
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    private function wishlistProps($wishlists): array
    {
        $items = collect($wishlists->items())->map(static function ($w) {
            $product = $w->product;
            if (! $product) {
                return null;
            }
            return [
                'id' => $w->id,
                'productId' => $product->id,
                'name' => $product->getTranslation('name'),
                'href' => $product->auction_product == 1 ? route('auction-product', $product->slug) : route('product', $product->slug),
                'imageUrl' => get_image($product->thumbnail),
                'price' => $product->auction_product == 1
                    ? html_entity_decode(strip_tags((string) single_price($product->starting_bid)), ENT_QUOTES, 'UTF-8')
                    : html_entity_decode(strip_tags((string) home_discounted_base_price($product)), ENT_QUOTES, 'UTF-8'),
                'basePrice' => $product->auction_product == 1 ? null : html_entity_decode(strip_tags((string) home_base_price($product)), ENT_QUOTES, 'UTF-8'),
            ];
        })->filter()->values();
        $links = [];
        if ($wishlists->hasPages()) {
            foreach ($wishlists->getUrlRange(1, $wishlists->lastPage()) as $page => $url) {
                $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $wishlists->currentPage()];
            }
        }
        return [
            'pageTitle' => translate('My Wishlist'),
            'items' => $items,
            'pagination' => ['links' => $links],
            'routes' => [
                'wishlistIndex' => route('wishlists.index'),
                'wishlistRemove' => route('wishlists.remove'),
                'addToCart' => route('cart.addToCart'),
            ],
            'labels' => [
                'empty' => translate('Your wishlist is empty'),
                'remove' => translate('Remove'),
                'addToCart' => translate('Add to Cart'),
                'pagination' => translate('Pagination'),
            ],
        ];
    }
}
