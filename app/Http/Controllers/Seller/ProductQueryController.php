<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\ProductQuery;
use Auth;
use Inertia\Inertia;
use Illuminate\Http\Request;

class ProductQueryController extends Controller
{
    /**
     * Retrieve queries that belongs to current seller
     */
    public function index()
    {
        $queries = ProductQuery::where('seller_id', Auth::id())->latest()->paginate(20);
        return Inertia::render('Seller/ProductQueries/Index', [
            'pageTitle' => translate('Product Queries'),
            'queries' => $queries->through(static fn ($query): array => [
                'id' => $query->id, 'showUrl' => route('seller.product_query.show', encrypt($query->id)),
                'product' => optional($query->product)->getTranslation('name'), 'customer' => optional($query->user)->name,
                'question' => $query->question, 'replied' => ! empty($query->reply),
                'createdAt' => optional($query->created_at)->format('d M, Y h:i A'),
            ]),
            'pagination' => ['links' => $queries->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
            'labels' => array_map(static fn ($v): string => translate($v), ['product' => 'Product', 'customer' => 'Customer', 'question' => 'Question', 'status' => 'Status', 'replied' => 'Replied', 'pending' => 'Pending', 'date' => 'Date', 'empty' => 'No queries found', 'pagination' => 'Query pages']),
        ]);
    }
    /**
     * Retrieve specific query using query id.
     */
    public function show($id)
    {
        $query = ProductQuery::find(decrypt($id));
        return Inertia::render('Seller/ProductQueries/Show', [
            'pageTitle' => translate('Product Query'),
            'query' => [
                'id' => $query->id, 'product' => optional($query->product)->getTranslation('name'), 'customer' => optional($query->user)->name,
                'question' => $query->question, 'reply' => $query->reply, 'createdAt' => optional($query->created_at)->format('d M, Y h:i A'),
            ],
            'routes' => ['index' => route('seller.product_query.index'), 'reply' => route('seller.product_query.reply', $query->id)],
            'labels' => array_map(static fn ($v): string => translate($v), ['back' => 'Back', 'product' => 'Product', 'customer' => 'Customer', 'question' => 'Question', 'reply' => 'Your Reply', 'replyPlaceholder' => 'Type your reply', 'submit' => 'Submit Reply', 'answered' => 'Answered']),
        ]);
    }
    /**
     * Store reply against the question from seller panel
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
        return redirect()->route('seller.product_query.index');
    }
}
