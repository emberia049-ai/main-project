<?php

namespace App\Http\Controllers\Seller;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTax;
use App\Models\ProductTranslation;
use App\Models\Upload;
use App\Models\User;
use App\Notifications\ShopProductNotification;
use App\Services\ProductService;
use App\Services\ProductStockService;
use App\Services\ProductTaxService;
use App\Services\FrequentlyBoughtProductService;
use Artisan;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class DigitalProductController  extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $products = Product::where('user_id', Auth::id())->where('digital', 1)->with(['main_category', 'product_translations'])->orderBy('created_at', 'desc')->paginate(10);
        return Inertia::render('Seller/DigitalProducts/Index', [
            'pageTitle' => translate('Digital Products'), 'sellerContext' => $this->sellerContext(),
            'routes' => $this->routes(), 'features' => ['approval' => (int) get_setting('product_approve_by_admin') === 1,
                'subscription' => addon_is_activated('seller_subscription'),
                'remainingUploads' => max(0, (int) (Auth::user()->shop?->product_upload_limit ?? 0) - Auth::user()->products()->count()),
                'packageUrl' => route('seller.seller_packages_list'),
                'productUpload' => route('seller.product_bulk_upload.index'),
                'packageName' => Auth::user()->shop?->seller_package?->getTranslation('name'),
                'packageLogo' => Auth::user()->shop?->seller_package?->logo ? uploaded_asset(Auth::user()->shop->seller_package->logo) : null,
            ],
            'routes' => $this->routes() + ['published' => route('seller.products.published'), 'featured' => route('seller.products.featured')],
            'items' => $products->getCollection()->map(static function (Product $product): array {
                return [
                    'id' => $product->id, 'name' => $product->getTranslation('name'), 'slug' => $product->slug,
                    'category' => $product->main_category?->getTranslation('name'), 'price' => single_price($product->unit_price),
                    'approved' => (int) $product->approved === 1, 'published' => (int) $product->published === 1,
                    'featured' => (int) $product->seller_featured === 1, 'lang' => env('DEFAULT_LANGUAGE'),
                    'productUrl' => route('product', $product->slug), 'downloadUrl' => route('seller.digitalproducts.download', encrypt($product->id)),
                ];
            })->values(),
            'pagination' => $this->pagination($products), 'labels' => $this->labels(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if (addon_is_activated('seller_subscription')) {
            if (!seller_package_validity_check()) {
                flash(translate('Please upgrade your package.'))->warning();
                return back();
            }
        }
        $categories = Category::where('parent_id', 0)
            ->where('digital', 1)
            ->with('childrenCategories')
            ->get();
        return $this->formPage('create', $categories);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(ProductRequest $request)
    {
        if (addon_is_activated('seller_subscription')) {
            if (!seller_package_validity_check()) {
                flash(translate('Please upgrade your package.'))->warning();
                return redirect()->route('seller.digitalproducts');
            }
        }

        // Product Store
        $product = (new ProductService)->store($request->except([
            '_token', 'tax_id', 'tax', 'tax_type'
        ]));

        $request->merge(['product_id' => $product->id, 'current_stock' => 0]);

        //Product categories
        $product->categories()->attach($request->category_ids);

        //Product Stock
        (new ProductStockService)->store($request->only([
            'unit_price', 'current_stock', 'product_id'
        ]), $product);

        //VAT & Tax
        if ($request->tax_id) {
            (new ProductTaxService)->store($request->only([
                'tax_id', 'tax', 'tax_type', 'product_id'
            ]));
        }

        // Frequently Bought Products
        (new FrequentlyBoughtProductService)->store($request->only([
            'product_id', 'frequently_bought_selection_type', 'fq_bought_product_ids', 'fq_bought_product_category_id'
        ]));

        // Product Translations
        $request->merge(['lang' => env('DEFAULT_LANGUAGE')]);
        ProductTranslation::create($request->only([
            'lang', 'name', 'description', 'product_id'
        ]));

        if (get_setting('product_approve_by_admin') == 1) {
            $users = User::findMany(User::where('user_type', 'admin')->first()->id);
            $data = array();
            $data['product_type']   = 'digital';
            $data['status']         = 'pending';
            $data['product']        = $product;
            $data['notification_type_id'] = get_notification_type('seller_product_upload', 'type')->id;

            Notification::send($users, new ShopProductNotification($data));
        }

        flash(translate('Digital Product has been inserted successfully'))->success();
        Artisan::call('view:clear');
        Artisan::call('cache:clear');
        return redirect()->route('seller.digitalproducts');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, $id)
    {
        $categories = Category::where('parent_id', 0)->where('digital', 1)->with('childrenCategories.childrenCategories')->get();
        $lang = $request->lang;
        $product = Product::where('user_id', Auth::id())->where('digital', 1)->with(['categories', 'taxes', 'frequently_bought_products.frequently_bought_product', 'product_translations'])->findOrFail($id);
        return $this->formPage('edit', $categories, $product, $lang);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */

    public function update(ProductRequest $request, Product $product)
    {
        abort_unless($product->user_id === Auth::id() && (int) $product->digital === 1, 403);
        //Product Update
        $product = (new ProductService)->update($request->except([
            '_token', 'tax_id', 'tax', 'tax_type'
        ]), $product);

        //Product Stock
        foreach ($product->stocks as $key => $stock) {
            $stock->delete();
        }

        $request->merge(['product_id' => $product->id, 'current_stock' => 0]);

        //Product categories
        $product->categories()->sync($request->category_ids);

        (new ProductStockService)->store($request->only([
            'unit_price', 'current_stock', 'product_id'
        ]), $product);

        //VAT & Tax
        if ($request->tax_id) {
            ProductTax::where('product_id', $product->id)->delete();
            (new ProductTaxService)->store($request->only([
                'tax_id', 'tax', 'tax_type', 'product_id'
            ]));
        }

        // Frequently Bought Products
        $product->frequently_bought_products()->delete();
        (new FrequentlyBoughtProductService)->store($request->only([
            'product_id', 'frequently_bought_selection_type', 'fq_bought_product_ids', 'fq_bought_product_category_id'
        ]));

        // Product Translations
        ProductTranslation::updateOrCreate(
            $request->only(['lang', 'product_id']),
            $request->only(['name', 'description'])
        );

        flash(translate('Product has been updated successfully'))->success();

        Artisan::call('view:clear');
        Artisan::call('cache:clear');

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
        $product = Product::where('user_id', Auth::id())->where('digital', 1)->findOrFail($id);
        (new ProductService)->destroy($product->id);

        flash(translate('Product has been deleted successfully'))->success();
        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        return back();
    }


    public function download(Request $request)
    {
        $product = Product::findOrFail(decrypt($request->id));
        if (Auth::user()->id == $product->user_id) {
            $upload = Upload::findOrFail($product->file_name);
            if (env('FILESYSTEM_DRIVER') == "s3") {
                return \Storage::disk('s3')->download($upload->file_name, $upload->file_original_name . "." . $upload->extension);
            } else {
                if (file_exists(base_path('public/' . $upload->file_name))) {
                    return response()->download(base_path('public/' . $upload->file_name));
                }
            }
        } else {
            abort(404);
        }
    }

    public function media()
    {
        return response()->json(Upload::where('user_id', Auth::id())->latest()->limit(80)->get()->map(static fn (Upload $upload): array => [
            'id' => $upload->id, 'name' => $upload->file_original_name . '.' . $upload->extension,
            'url' => uploaded_asset($upload->id), 'type' => $upload->type,
        ])->values());
    }

    public function relatedSearch(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120', 'category' => 'nullable|integer', 'product_id' => 'nullable|integer']);
        $products = (new ProductService())->product_search([
            'product_type' => 'digital', 'search_key' => $request->search, 'category' => $request->category,
            'product_id' => $request->product_id,
        ]);
        return response()->json($products->map(static fn (Product $product): array => [
            'id' => $product->id, 'name' => $product->getTranslation('name'), 'category' => $product->main_category?->getTranslation('name'),
            'image' => uploaded_asset($product->thumbnail_img), 'price' => single_price($product->unit_price),
        ])->values());
    }

    private function formPage(string $mode, $categories, ?Product $product = null, ?string $lang = null)
    {
        $taxes = \App\Models\Tax::where('tax_status', 1)->get();
        $taxRows = $taxes->map(static function ($tax) use ($product): array {
            $existing = $product?->taxes?->firstWhere('tax_id', $tax->id);
            return ['id' => $tax->id, 'name' => $tax->name, 'amount' => $existing?->tax ?? 0, 'type' => $existing?->tax_type ?? 'amount'];
        })->values();
        $translation = $product?->product_translations->firstWhere('lang', $lang ?: env('DEFAULT_LANGUAGE'));
        $related = $product?->frequently_bought_products->whereNull('category_id')->map(static fn ($row): ?array => $row->frequently_bought_product ? [
            'id' => $row->frequently_bought_product->id, 'name' => $row->frequently_bought_product->getTranslation('name'),
            'category' => $row->frequently_bought_product->main_category?->getTranslation('name'),
            'image' => uploaded_asset($row->frequently_bought_product->thumbnail_img), 'price' => single_price($row->frequently_bought_product->unit_price),
        ] : null)->filter()->values() ?? collect();
        $fileIds = collect([$product?->file_name, $product?->thumbnail_img, $product?->meta_img])
            ->merge(explode(',', (string) ($product?->photos ?? '')))->filter()->unique();

        return Inertia::render('Seller/DigitalProducts/Form', [
            'pageTitle' => translate($mode === 'edit' ? 'Edit Product' : 'Add Your Product'),
            'sellerContext' => $this->sellerContext(), 'routes' => $this->routes(), 'mode' => $mode,
            'categories' => $categories->map(fn (Category $category): array => $this->categoryNode($category))->values(),
            'taxes' => $taxRows, 'lang' => $lang ?: env('DEFAULT_LANGUAGE'),
            'languages' => \App\Models\Language::where('status', 1)->get()->map(static fn ($language): array => ['code' => $language->code, 'name' => $language->name])->values(),
            'features' => ['approval' => (int) get_setting('product_approve_by_admin') === 1,
                'remainingUploads' => max(0, (int) (Auth::user()->shop?->product_upload_limit ?? 0) - Auth::user()->products()->count()),
                'subscription' => addon_is_activated('seller_subscription')],
            'record' => $product ? [
                'id' => $product->id, 'name' => $translation?->name ?? $product->getTranslation('name'),
                'description' => $translation?->description ?? $product->description, 'slug' => $product->slug,
                'fileName' => $product->file_name, 'photos' => $product->photos, 'thumbnail' => $product->thumbnail_img,
                'metaTitle' => $product->meta_title, 'metaDescription' => $product->meta_description, 'metaImage' => $product->meta_img,
                'unitPrice' => $product->unit_price, 'discount' => $product->discount, 'discountType' => $product->discount_type,
                'dateRange' => $product->discount_start_date && $product->discount_end_date
                    ? date('d-m-Y H:i:s', $product->discount_start_date) . ' to ' . date('d-m-Y H:i:s', $product->discount_end_date) : '',
                'tags' => array_values(array_filter(explode(',', (string) $product->tags))),
                'categoryIds' => $product->categories->pluck('id')->map(static fn ($id): int => (int) $id)->values(),
                'mainCategoryId' => $product->category_id, 'selectionType' => $product->frequently_bought_products->first()?->category_id ? 'category' : 'product',
                'selectedRelatedCategory' => $product->frequently_bought_products->first()?->category_id,
            ] : null,
            'relatedProducts' => $related,
            'imageUrls' => Upload::whereIn('id', $fileIds)->get()->mapWithKeys(static fn (Upload $upload): array => [$upload->id => uploaded_asset($upload->id)]),
            'labels' => $this->labels(),
        ]);
    }

    private function categoryNode(Category $category): array
    {
        return ['id' => $category->id, 'name' => $category->getTranslation('name'),
            'children' => $category->childrenCategories->map(fn (Category $child): array => $this->categoryNode($child))->values()];
    }

    private function pagination($paginator): array
    {
        return ['lastPage' => $paginator->lastPage(), 'links' => $paginator->linkCollection()->map(static fn ($link): array => [
            'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'url' => $link['url'], 'active' => (bool) $link['active'],
        ])->values()];
    }

    private function sellerContext(): array
    {
        $user = Auth::user(); $shop = $user?->shop;
        return ['name' => $shop?->name ?: $user?->name, 'email' => $user?->email,
            'logoUrl' => $shop?->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
            'type' => $user?->seller_type, 'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'businessDirectoryEnabled' => (int) ($user?->business_directory_flag ?? 0) === 1];
    }

    private function routes(): array
    {
        return ['index' => route('seller.business-directory.index'), 'dashboard' => route('seller.dashboard'),
            'marketplace' => route('seller.market'), 'products' => route('seller.products'), 'imports' => route('seller.imported_products'),
            'orders' => route('seller.orders.index'), 'shop' => route('seller.shop.index'), 'logout' => route('logout'),
            'digitalIndex' => route('seller.digitalproducts'), 'create' => route('seller.digitalproducts.create'),
            'store' => route('seller.digitalproducts.store'), 'updateBase' => url('/seller/digitalproducts/update'),
            'editBase' => url('/seller/digitalproducts'), 'deleteBase' => url('/seller/digitalproducts/destroy'),
            'downloadBase' => url('/seller/digitalproducts/download'), 'media' => route('seller.digitalproducts.media'),
            'relatedSearch' => route('seller.digitalproducts.related-search'), 'categoryBulk' => route('seller.pdf.download_category'),
            'brandBulk' => route('seller.pdf.download_brand'), 'bulkUpload' => route('seller.bulk_product_upload'),
            'physicalProducts' => route('seller.products'), 'published' => route('seller.products.published'),
            'featured' => route('seller.products.featured')];
    }

    private function labels(): array
    {
        $keys = ['dashboard'=>'Dashboard','businessDirectory'=>'Business Directory','marketplace'=>'Marketplace','products'=>'Products','imports'=>'My Imports','orders'=>'Orders','shopSettings'=>'Shop Settings','menuSearch'=>'Search in menu','sellerNavigation'=>'Seller navigation','skipToContent'=>'Skip to main content','verificationRequired'=>'Seller verification is required.','logout'=>'Log out','digitalProducts'=>'Digital Products','allProducts'=>'All Products','addProduct'=>'Add New Digital Product','physicalProducts'=>'Physical Products','bulkUpload'=>'Bulk Products Upload','remainingUploads'=>'Remaining Uploads','currentPackage'=>'Current Package','noPackage'=>'No Package Found','upgradePackage'=>'Upgrade Package','name'=>'Product Name','category'=>'Category','price'=>'Base Price','approval'=>'Approval','approved'=>'Approved','pending'=>'Pending','published'=>'Published','featured'=>'Featured','on'=>'On','off'=>'Off','options'=>'Options','edit'=>'Edit','download'=>'Download','delete'=>'Delete','confirmDelete'=>'Delete this digital product?','empty'=>'No digital products yet.','previous'=>'Previous','next'=>'Next','pagination'=>'Digital product pages','general'=>'General','productFile'=>'Downloadable product file','tags'=>'Tags','tagHint'=>'Add a tag, then press Enter.','images'=>'Images','gallery'=>'Gallery images','thumbnail'=>'Thumbnail image','meta'=>'Meta Tags','metaTitle'=>'Meta Title','metaDescription'=>'Meta Description','metaImage'=>'Meta Image','unitPrice'=>'Unit price','discountType'=>'Discount type','tax'=>'Tax','flat'=>'Flat','percent'=>'Percent','discountRange'=>'Discount Date Range','selectDate'=>'Select date range','discount'=>'Discount','description'=>'Description','frequentlyBought'=>'Frequently Bought Together','selectProduct'=>'Select Products','selectCategory'=>'Select Category','addMore'=>'Add More','categoryTree'=>'Product Category','selectMain'=>'Select Main Category','save'=>'Save Product','update'=>'Update Product','clearTempdata'=>'Clear Tempdata','imagePicker'=>'Select files','upload'=>'Upload file','remove'=>'Remove','searchProducts'=>'Search products','search'=>'Search','noSearchResults'=>'No products found.','relatedCategory'=>'Frequently bought category','close'=>'Close','chooseFile'=>'Choose file','uploading'=>'Uploading…','error'=>'Something went wrong.','selectLanguage'=>'Language','slug'=>'Slug','cancel'=>'Cancel','categoryRequired'=>'Select at least one category and choose a main category.','file'=>'File','noImages'=>'No uploaded files available.'];
        return array_map(static fn (string $value): string => translate($value), $keys);
    }
}
