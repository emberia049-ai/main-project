<?php

namespace App\Http\Controllers\Seller;

use App\Models\Product;
use Inertia\Inertia;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $sortSearch     =  $request->search != null ? $request->search : null; 
        $sortByRating   =  $request->rating != null ? $request->rating : null; 
        $sellerID       =  $request->seller_id != null ? $request->seller_id : 'all'; 

        $products = Product::join('reviews', 'reviews.product_id', '=', 'products.id')
                    ->where('products.user_id', auth()->user()->id)
                    ->groupBy('products.id');
        $products = $sortByRating != null ? $products->orderBy('products.rating', $sortByRating) : $products->orderBy('products.created_at', 'desc');
 
        if ($sortSearch != null) {
            $products->where(function ($q) use ($sortSearch){
                $q->where('products.name', 'like', '%'.$sortSearch.'%')
                ->orWhereHas('product_translations', function ($q) use ($sortSearch) {
                    $q->where('name', 'like', '%' . $sortSearch . '%');
                });
            });
        }        
        $products = $products->select("products.id","products.thumbnail_img", "products.name", "products.user_id",  "products.rating")->paginate(15);
        return Inertia::render('Seller/Reviews/Index', [
            'pageTitle' => translate('Product Reviews'),
            'filters' => ['search' => $sortSearch, 'rating' => $sortByRating],
            'products' => $products->through(static fn ($product): array => [
                'id' => $product->id, 'name' => $product->getTranslation('name'), 'thumbnail' => $product->thumbnail_img ? uploaded_asset($product->thumbnail_img) : null,
                'rating' => (float) $product->rating, 'reviewsUrl' => route('seller.product_reviews', $product->id),
            ]),
            'pagination' => ['links' => $products->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
            'labels' => array_map(static fn ($v): string => translate($v), ['searchPlaceholder' => 'Search product', 'sortByRating' => 'Sort by rating', 'asc' => 'Ascending', 'desc' => 'Descending', 'filter' => 'Filter', 'product' => 'Product', 'rating' => 'Rating', 'empty' => 'No reviewed products found', 'pagination' => 'Review pages']),
        ]);
    }

    public function detailReviews(Request $request, $productId){
        $product = Product::whereId($productId)->first();
        if (env('DEMO_MODE') != 'On') {
            $product->reviews()->update(['viewed' => 1]);
        }
        $reviews = $product->reviews()->paginate(15);
        return Inertia::render('Seller/Reviews/Detail', [
            'pageTitle' => translate('Reviews').' - '.$product->getTranslation('name'),
            'product' => ['id' => $product->id, 'name' => $product->getTranslation('name')],
            'reviews' => $reviews->through(static fn ($review): array => [
                'id' => $review->id, 'user' => optional($review->user)->name, 'rating' => (float) $review->rating,
                'comment' => $review->comment, 'createdAt' => optional($review->created_at)->format('d M, Y h:i A'),
            ]),
            'pagination' => ['links' => $reviews->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
            'routes' => ['index' => route('seller.reviews.index')],
            'labels' => array_map(static fn ($v): string => translate($v), ['back' => 'Back', 'empty' => 'No reviews found', 'pagination' => 'Review pages']),
        ]);
    }

}
