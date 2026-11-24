<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductQuery;
use App\Models\User;
use Auth;
use Illuminate\Http\Request;

class ProductQueryController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_product_queries'])->only('admin_index');
    }

    /**
     * Retrieve queries that belongs to current seller
     */
    public function index()
    {
        $admin_id = get_admin()->id;
        $queries = ProductQuery::where('seller_id', $admin_id)->latest()->paginate(20);
        return view('backend.support.product_query.index', compact('queries'));
    }

    /**
     * Retrieve specific query using query id.
     */
    public function show($id)
    {
        $query = ProductQuery::find(decrypt($id));
        return view('backend.support.product_query.show', compact('query'));
    }

    /**
     * store products queries through the ProductQuery model
     * data comes from product details page
     * authenticated user can leave queries about the product
     */
    public function store(Request $request)
    {
        $isB2bInquiry = $request->exists('quantity') || $request->exists('contact') || $request->exists('required_date');
        $this->validate($request, $isB2bInquiry ? [
            'product' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1|max:100000',
            'contact' => 'required|string|max:255',
            'required_date' => 'required|date',
        ] : [
            'question' => 'required|string|max:2000',
            'product' => 'required|integer|exists:products,id',
        ]);
        $product = Product::whereKey($request->product)->where('approved', 1)->where('published', 1)->firstOrFail();
        $question = $isB2bInquiry
            ? "B2B inquiry\nProduct: {$product->id}\nQuantity: " . (int) $request->quantity . "\nContact: {$request->contact}\nRequired date: {$request->required_date}"
            : $request->question;

        $query = new ProductQuery();
        $query->customer_id = Auth::id();
        $query->seller_id = $product->user_id;
        $query->product_id = $product->id;
        $query->question = $question;
        $query->save();
        flash(translate('Your query has been submittes successfully'))->success();
        return redirect()->back();
    }

    /**
     * Store reply against the question from Admin panel
     */

    public function reply(Request $request, $id)
    {
        $this->validate($request, [
            'reply' => 'required',
        ]);
        $query = ProductQuery::find($id);
        $query->reply = $request->reply;
        $query->save();
        flash(translate('Replied successfully!'))->success();
        return redirect()->route('product_query.index');
    }
}
