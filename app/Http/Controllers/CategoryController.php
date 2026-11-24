<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Product;
use App\Models\CategoryTranslation;
use App\Models\User;
use App\Utility\CategoryUtility;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Cache;

class CategoryController extends Controller
{
    public function __construct() {
        // Staff Permission Check
        $this->middleware(['permission:view_product_categories'])->only('index');
        $this->middleware(['permission:add_product_category'])->only('create', 'store');
        $this->middleware(['permission:edit_product_category'])->only('edit', 'update');
        $this->middleware(['permission:delete_product_category'])->only('destroy');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $sort_search =null;
        $categories = Category::orderBy('order_level', 'desc');
        if ($request->has('search')){
            $sort_search = $request->search;
            $categories = $categories->where('name', 'like', '%'.$sort_search.'%');
        }
        $categories = $categories->paginate(15);
        return view('backend.product.categories.index', compact('categories', 'sort_search'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $categories = Category::where('parent_id', 0)
            ->where('digital', 0)
            ->with('childrenCategories')
            ->get();

    return view('backend.product.categories.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $category = new Category;
        $category->name = $request->name;
        $category->order_level = 0;
        if($request->order_level != null) {
            $category->order_level = $request->order_level;
        }
        $category->digital = $request->digital;
        $category->banner = $request->banner;
        $category->icon = $request->icon;
        $category->cover_image = $request->cover_image;
        $category->meta_title = $request->meta_title;
        $category->meta_description = $request->meta_description;

        if ($request->parent_id != "0") {
            $category->parent_id = $request->parent_id;

            $parent = Category::find($request->parent_id);
            $category->level = $parent->level + 1 ;
        }

        if ($request->slug != null) {
            $category->slug = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', $request->slug));
        }
        else {
            $category->slug = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', $request->name)).'-'.Str::random(5);
        }
        $commission = $this->validatedCommission($request);
        if ($commission === null) {
            return back();
        }
        $category->commision_rate = $commission['rate'];
        $category->commission_rate_type = $commission['type'];
        $category->seller_commission_rate = $commission['seller_rate'];
        $category->seller_commission_rate_type = $commission['seller_type'];
        $category->commission = $commission['rate'] > 0 ? 1 : 0;

        $category->save();
        $this->auditCategoryCommission($category, null);

        $category->attributes()->sync($request->filtering_attributes);

        $category_translation = CategoryTranslation::firstOrNew(['lang' => env('DEFAULT_LANGUAGE'), 'category_id' => $category->id]);
        $category_translation->name = $request->name;
        $category_translation->save();

        flash(translate('Category has been inserted successfully'))->success();
        return redirect()->route('categories.index');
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
    public function edit(Request $request, $id)
    {
        $lang = $request->lang;
        $category = Category::findOrFail($id);
        $categories = Category::where('parent_id', 0)
            ->where('digital', $category->digital)
            // ->with('childrenCategories')
            // ->whereNotIn('id', CategoryUtility::children_ids($category->id, true))->where('id', '!=' , $category->id)
            ->with(['childrenCategories' => function ($query) use ($category) {
                $query->whereNotIn('id', CategoryUtility::children_ids($category->id, true))
                      ->where('id', '!=' , $category->id);
            }])
            ->orderBy('name','asc')
            ->get();

        return view('backend.product.categories.edit', compact('category', 'categories', 'lang'));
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
        $category = Category::findOrFail($id);
        $lang = $request->input('lang') ?: env('DEFAULT_LANGUAGE', 'en');
        if($lang == env("DEFAULT_LANGUAGE", 'en')){
            $category->name = $request->name;
        }
        if($request->order_level != null) {
            $category->order_level = $request->order_level;
        }
        $category->digital = $request->digital;
        $category->banner = $request->banner;
        $category->icon = $request->icon;
        $category->cover_image = $request->cover_image;
        $category->meta_title = $request->meta_title;
        $category->meta_description = $request->meta_description;

        $previous_level = $category->level;

        if ($request->parent_id != "0") {
            $category->parent_id = $request->parent_id;

            $parent = Category::find($request->parent_id);
            $category->level = $parent->level + 1 ;
        }
        else{
            $category->parent_id = 0;
            $category->level = 0;
        }

        // if($category->level > $previous_level){
        //     CategoryUtility::move_level_down($category->id);
        // }
        // elseif ($category->level < $previous_level) {
        //     CategoryUtility::move_level_up($category->id);
        // }

        if ($request->slug != null) {
            $category->slug = strtolower($request->slug);
        }
        else {
            $category->slug = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', $request->name)).'-'.Str::random(5);
        }


        $commission = $this->validatedCommission($request);
        if ($commission === null) {
            return back();
        }
        $previous = [
            'rate' => $category->commision_rate,
            'type' => $category->commission_rate_type,
            'seller_rate' => $category->seller_commission_rate,
            'seller_type' => $category->seller_commission_rate_type,
        ];
        $category->commision_rate = $commission['rate'];
        $category->commission_rate_type = $commission['type'];
        $category->seller_commission_rate = $commission['seller_rate'];
        $category->seller_commission_rate_type = $commission['seller_type'];
        $category->commission = $commission['rate'] > 0 ? 1 : 0;

        $category->save();
        $this->auditCategoryCommission($category, $previous);

        //Updating childer categories level
        CategoryUtility::update_child_level($category->id);

        $category->attributes()->sync($request->filtering_attributes);

        $category_translation = CategoryTranslation::firstOrNew(['lang' => $lang, 'category_id' => $category->id]);
        $category_translation->name = $request->name;
        $category_translation->save();

        Cache::forget('featured_categories');
        flash(translate('Category has been updated successfully'))->success();
        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $category->attributes()->detach();

        // Category Translations Delete
        foreach ($category->category_translations as $key => $category_translation) {
            $category_translation->delete();
        }

        foreach (Product::where('category_id', $category->id)->get() as $product) {
            $product->category_id = null;
            $product->save();
        }

        CategoryUtility::delete_category($id);
        Cache::forget('featured_categories');

        flash(translate('Category has been deleted successfully'))->success();
        return redirect()->route('categories.index');
    }

    public function updateFeatured(Request $request)
    {
        $category = Category::findOrFail($request->id);
        $category->featured = $request->status;
        $category->save();
        Cache::forget('featured_categories');
        return 1;
    }

    public function categoriesByType(Request $request)
    {
        $categories = Category::where('parent_id', 0)
            ->where('digital', $request->digital)
            ->with('childrenCategories')
            ->get();

        return view('backend.product.categories.categories_option', compact('categories'));
    }

    public function categoriesWiseProductDiscount(Request $request){
        $sort_search =null;
        $categories = Category::orderBy('order_level', 'desc');
        if ($request->has('search')){
            $sort_search = $request->search;
            $categories = $categories->where('name', 'like', '%'.$sort_search.'%');
        }
        $categories = $categories->paginate(15);
        return view('backend.product.category_wise_discount.set_discount', compact('categories', 'sort_search'));
    }

    private function validatedCommission(Request $request): ?array
    {
        $type = (string) $request->input('commission_rate_type', 'percentage');
        $sellerType = (string) $request->input('seller_commission_rate_type', 'percentage');
        if (!in_array($type, ['percentage', 'flat'], true) || !in_array($sellerType, ['percentage', 'flat'], true)) {
            flash(translate('Commission type is invalid.'))->error();
            return null;
        }

        $rawRate = $request->input('commision_rate', 0);
        $rawSellerRate = $request->input('seller_commission_rate', 0);
        if (($request->filled('commision_rate') && !is_numeric($rawRate)) || ($request->filled('seller_commission_rate') && !is_numeric($rawSellerRate))) {
            flash(translate('Commission must be a number.'))->error();
            return null;
        }

        $rate = (float) $rawRate;
        $sellerRate = (float) $rawSellerRate;
        if ($rate < 0 || $sellerRate < 0) {
            flash(translate('Commission cannot be negative.'))->error();
            return null;
        }
        if (($type === 'percentage' && $rate > 100) || ($sellerType === 'percentage' && $sellerRate > 100)) {
            flash(translate('Percentage commission cannot exceed 100.'))->error();
            return null;
        }

        return [
            'type' => $type,
            'rate' => $rate,
            'seller_type' => $sellerType,
            'seller_rate' => $sellerRate,
        ];
    }

    private function auditCategoryCommission(Category $category, ?array $previous): void
    {
        $current = [
            'rate' => $category->commision_rate,
            'type' => $category->commission_rate_type,
            'seller_rate' => $category->seller_commission_rate,
            'seller_type' => $category->seller_commission_rate_type,
        ];
        if ($previous !== null && $previous == $current) {
            return;
        }

        Log::info('commission.category.changed', [
            'category_id' => $category->id,
            'previous' => $previous,
            'value' => $current,
            'actor_id' => auth()->id(),
        ]);
    }
}
