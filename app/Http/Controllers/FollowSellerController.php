<?php

namespace App\Http\Controllers;

use App\Models\FollowSeller;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FollowSellerController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $followed_sellers = FollowSeller::where('user_id', Auth::user()->id)->orderBy('shop_id', 'asc')->paginate(10);

        $items = collect($followed_sellers->items())->map(function ($followed) {
            $shop = $followed->shop;
            if (! $shop) {
                return null;
            }
            return [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
                'logo' => uploaded_asset($shop->logo),
                'rating' => (float) $shop->rating,
                'numOfReviews' => (int) $shop->num_of_reviews,
                'visitUrl' => route('shop.visit', $shop->slug),
                'removeUrl' => route('followed_seller.remove', ['id' => $shop->id]),
            ];
        })->filter()->values()->all();

        $links = [];
        if ($followed_sellers->hasPages()) {
            foreach ($followed_sellers->getUrlRange(1, $followed_sellers->lastPage()) as $page => $url) {
                $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $followed_sellers->currentPage()];
            }
        }

        return Inertia::render('Customer/FollowedSellers/Index', [
            'pageTitle' => translate('Followed Sellers'),
            'sellers' => $items,
            'pagination' => ['links' => $links],
            'labels' => [
                'reviews' => translate('reviews'),
                'unfollow' => translate('Unfollow This Seller'),
                'visitStore' => translate('Visit Store'),
                'empty' => translate("There isn't anything added yet"),
                'pagination' => translate('Pagination'),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if(isCustomer()){
            $followed_seller = FollowSeller::where('user_id', Auth::user()->id)->where('shop_id', $request->id)->first();
            if($followed_seller == null){
                FollowSeller::insert([
                    'user_id' => Auth::user()->id,
                    'shop_id' => $request->id
                ]);
            }
            flash(translate('Seller is followed Successfully'))->success();
            return back();
        }
        flash(translate('You need to login as a customer to follow this seller'))->success();
        return back();
    }

    public function remove(Request $request)
    {
        $followed_seller = FollowSeller::where('user_id', Auth::user()->id)->where('shop_id', $request->id)->first();
        if($followed_seller!=null){
            FollowSeller::where('user_id', Auth::user()->id)->where('shop_id', $request->id)->delete();
            flash(translate('Seller is unfollowed Successfully'))->success();
            return back();
        }
    }
}
