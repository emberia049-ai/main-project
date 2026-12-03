<?php

namespace App\Http\Controllers\Seller;

use AizPackages\CombinationGenerate\Services\CombinationService;
use App\Http\Requests\ProductRequest;
use App\Http\Requests\SellerProductUpdateRequest;
use Illuminate\Http\Request;
use App\Models\AttributeValue;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Color;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Note;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTranslation;
use App\Models\Wishlist;
use App\Models\User;
use App\Models\ProductSellerMap;
use App\Models\SellerCategoryPreference;
use App\Services\CatalogModeration;
use App\Services\CommissionResolverService;
use App\Models\Tax;
use App\Models\Warranty;
use App\Notifications\ShopProductNotification;
use Artisan;
use Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Crypt;


use App\Services\ProductService;
use App\Services\ProductTaxService;
use App\Services\ProductFlashDealService;
use App\Services\ProductStockService;
use App\Services\FrequentlyBoughtProductService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ProductController extends Controller
{
    protected $productService;
    protected $productCategoryService;
    protected $productTaxService;
    protected $productFlashDealService;
    protected $productStockService;
    protected $frequentlyBoughtProductService;

    public function __construct(
        ProductService $productService,
        ProductTaxService $productTaxService,
        ProductFlashDealService $productFlashDealService,
        ProductStockService $productStockService,
        FrequentlyBoughtProductService $frequentlyBoughtProductService
    ) {
        $this->productService = $productService;
        $this->productTaxService = $productTaxService;
        $this->productFlashDealService = $productFlashDealService;
        $this->productStockService = $productStockService;
        $this->frequentlyBoughtProductService = $frequentlyBoughtProductService;
    }

    public function index(Request $request)
    {
        $search = null;
        $products = Product::where('user_id', Auth::user()->id)->where('digital', 0)->where('auction_product', 0)->where('wholesale_product', 0)->orderBy('created_at', 'desc');
        if ($request->has('search')) {
            $search = $request->search;
            $products = $products->where('name', 'like', '%' . $search . '%');
        }
        $products = $products->with(['stocks', 'main_category', 'user'])->paginate(10)->withQueryString();
        $rows = $products->getCollection()->map(function ($product) {
            $price = discount_in_percentage($product) > 0
                ? home_discounted_base_price($product, false)
                : home_base_price($product, false);
            $map = ProductSellerMap::where('source_seller_id', $product->user_id)->where('product_id', $product->id)->first();
            $economics = app(CommissionResolverService::class)->sellerListingEconomics(
                $product,
                $map,
                (float) $price
            );
            $adminFee = $economics['platform_fee'];
            $sellerPayout = $economics['seller_payout'];
            $moderation = app(CatalogModeration::class);
            $approvalState = $moderation->productState($product);

            return [
                'id' => $product->id, 'name' => $product->getTranslation('name'), 'skuHash' => $map->encrypted_hash ?? '',
                'url' => url('/product/' . $product->slug . '/' . ($map->encrypted_hash ?? '')),
                'quantity' => (int) $product->stocks->sum('qty'), 'price' => single_price($product->unit_price),
                'platformFee' => $adminFee > 0 ? single_price($adminFee) : '',
                'sellerSale' => $sellerPayout > 0 ? single_price($sellerPayout) : '',
                'approved' => $approvalState === 'approved',
                'approvalState' => $approvalState,
                'rejectionReason' => $moderation->productReason($product),
                'published' => (int) $product->published === 1,
                'featured' => (int) $product->seller_featured === 1,
                'importHistoryUrl' => route('seller.import_history', ['id' => $product->id]),
                'editUrl' => route('seller.products.edit', ['id' => $product->id, 'lang' => env('DEFAULT_LANGUAGE')]),
                'duplicateUrl' => route('seller.products.duplicate', $product->id),
                'deleteUrl' => route('seller.products.destroy', $product->id),
            ];
        });

        $shop = Auth::user()->shop;
        $profileModeration = app(CatalogModeration::class);

        return Inertia::render('Seller/Products/Index', [
            'pageTitle' => translate('Products'), 'mode' => 'products', 'products' => $rows,
            'profile' => [
                'state' => $shop ? $profileModeration->sellerState($shop) : 'pending',
                'rejectionReason' => $shop ? $profileModeration->sellerReason($shop) : null,
            ],
            'pagination' => $this->sellerPagination($products), 'search' => $search,
            'approvalEnabled' => (int) get_setting('product_approve_by_admin') === 1,
            'createUrl' => route('seller.products.create'), 'searchUrl' => route('seller.products'), 'routes' => $this->sellerProductRoutes(),
            'labels' => $this->sellerProductLabels(),
        ]);
    }

    private function sellerPagination($paginator): array
    {
        return [
            'currentPage' => $paginator->currentPage(), 'lastPage' => $paginator->lastPage(),
            'from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total(),
            'links' => collect($paginator->linkCollection())->map(fn ($link) => [
                'url' => $link['url'], 'label' => strip_tags($link['label']), 'active' => $link['active'],
            ])->values(),
        ];
    }

    private function sellerProductRoutes(): array
    {
        return [
            'products' => route('seller.products'), 'imported' => route('seller.imported_products'),
            'create' => route('seller.products.create'), 'published' => route('seller.products.published'),
            'featured' => route('seller.products.featured'), 'bulkDelete' => route('seller.products.bulk-delete'),
            'bulkImportedDelete' => route('seller.imported_products.bulk-delete'),
        ];
    }

    private function sellerProductLabels(): array
    {
        return [
            'products' => translate('Products'), 'importedProducts' => translate('Imported Products'),
            'allProducts' => translate('All Products'), 'allImports' => translate('All Imports'),
            'addProduct' => translate('Add New Product'), 'search' => translate('Search product'),
            'bulkAction' => translate('Bulk Action'), 'deleteSelection' => translate('Delete selection'),
            'name' => translate('Name'), 'quantity' => translate('Current Qty'), 'price' => translate('Listing Price'),
            'platformFee' => translate('Platform Fee'), 'yourSale' => translate('Your sale'),
            'approval' => translate('Approval'), 'approved' => translate('Approved'), 'pending' => translate('Pending'),
            'rejected' => translate('Rejected'), 'profileStatus' => translate('Profile status'),
            'published' => translate('Published'), 'featured' => translate('Featured'), 'options' => translate('Options'),
            'trackImports' => translate('Track Imports'), 'view' => translate('View'), 'edit' => translate('Edit'),
            'duplicate' => translate('Duplicate'), 'delete' => translate('Delete'), 'category' => translate('Category'), 'brand' => translate('Brand'),
            'profit' => translate('Profit Per Quantity'), 'importer' => translate('Importer'), 'empty' => translate('No products found.'),
            'selectAll' => translate('Select all products'), 'selectRow' => translate('Select product'),
            'searchSubmit' => translate('Search'), 'showing' => translate('Showing'), 'of' => translate('of'),
        ];
    }

    public function imported_products(Request $request)
    {
        $search = $request->query('search');

        // Get product IDs that are imported and belong to the logged-in seller
        $product_ids = ProductSellerMap::where('seller_id', auth()->user()->id)
            ->where('imported', 1)
            ->orderBy('created_at', 'desc');
        if ($search) {
            $product_ids->whereHas('product', fn ($query) => $query->where('name', 'like', '%' . $search . '%'));
        }
             // Retrieve only product IDs
       
        // Get products that match the IDs
        // $products = Product::whereIn('id', $product_ids)
        //     ->where('digital', 0)
        //     ->where('auction_product', 0)
        //     ->where('wholesale_product', 0)
        //     ->orderBy('created_at', 'desc');

        
            // dd($products);
        // Apply search filter if provided
        // if ($request->has('search')) {
        //     $search = $request->search;
        //     $products = $products->where('name', 'like', '%' . $search . '%');
        // }

        // Paginate results
        $product_ids = $product_ids->with(['product.main_category', 'product.thumbnail'])->paginate(10)->withQueryString();
        $rows = $product_ids->getCollection()->map(function ($mapping) {
            $product = $mapping->product;
            if (!$product) return null;
            $price = discount_in_percentage($product) > 0
                ? home_discounted_base_price($product, false)
                : home_base_price($product, false);
            $category = $product->main_category;
            $economics = app(CommissionResolverService::class)->sellerListingEconomics(
                $product,
                $mapping,
                (float) $price
            );

            return [
                'id' => $mapping->id, 'productId' => $product->id, 'name' => $product->getTranslation('name'),
                'category' => $category?->getTranslation('name'),
                'sellerProfit' => single_price($economics['reseller_commission']),
                'lineageDepth' => (int) $mapping->lineage_depth,
                'parentMapId' => $mapping->parent_map_id,
                'derivativeToken' => $mapping->original_skin,
                'url' => route('product.skin_url', [$product->slug, $mapping->encrypted_hash]),
                'deleteUrl' => route('seller.imported_products.destroy', $mapping->id),
            ];
        })->filter()->values();

        return Inertia::render('Seller/Products/Index', [
            'pageTitle' => translate('Imported Products'), 'mode' => 'imported', 'notice' => session('success'),
            'readOnlyLabel' => 'Canonical catalog details are read-only.', 'products' => $rows,
            'pagination' => $this->sellerPagination($product_ids), 'search' => $search,
            'approvalEnabled' => false, 'searchUrl' => route('seller.imported_products'), 'routes' => $this->sellerProductRoutes(), 'labels' => $this->sellerProductLabels(),
        ]);
    }
    public function checkSku(Request $request)
    {
        $exists = DB::table('product_stocks')->where('sku', $request->sku)->exists();
        return response()->json(['exists' => $exists]);
    }

    public function import_history(Request $request)
    {
        $search = null;

        $product = Product::where('user_id', auth()->id())->findOrFail($request->id);
        // Get product IDs that are imported and belong to the logged-in seller
        $product_ids = ProductSellerMap::where('source_seller_id', auth()->user()->id)
            ->where('imported', 1)
            ->where('product_id', $request->id)
            ->orderBy('created_at', 'desc');
             // Retrieve only product IDs
       
        // Get products that match the IDs
        // $products = Product::whereIn('id', $product_ids)
        //     ->where('digital', 0)
        //     ->where('auction_product', 0)
        //     ->where('wholesale_product', 0)
        //     ->orderBy('created_at', 'desc');

        
            // dd($products);
        // Apply search filter if provided
        // if ($request->has('search')) {
        //     $search = $request->search;
        //     $products = $products->where('name', 'like', '%' . $search . '%');
        // }

        // Paginate results
        $product_ids = $product_ids->with(['product.thumbnail', 'product.main_category', 'product.product_translations'])->paginate(10)->withQueryString();
        $ownerMap = ProductSellerMap::where('product_id', $product->id)->where('seller_id', $product->user_id)->where('source_seller_id', $product->user_id)->first();
        $rows = $product_ids->getCollection()->map(function ($mapping) {
            $item = $mapping->product;
            $seller = User::find($mapping->seller_id);
            if (!$item) return null;
            return [
                'id' => $mapping->id, 'productId' => $item->id, 'name' => $item->getTranslation('name'),
                'category' => $item->main_category?->getTranslation('name'), 'skinHash' => $mapping->encrypted_hash ?? '',
                'url' => url('/product/' . $item->slug . '/' . ($mapping->encrypted_hash ?? '')),
                'sellerName' => $seller?->name ?? '', 'sellerAvatar' => $seller && $seller->avatar_original ? uploaded_asset($seller->avatar_original) : static_asset('assets/img/avatar-place.png'),
            ];
        })->filter()->values();

        return Inertia::render('Seller/Products/Index', [
            'pageTitle' => translate('Track Imports for') . ' ' . $product->getTranslation('name'), 'mode' => 'history', 'products' => $rows,
            'pagination' => $this->sellerPagination($product_ids), 'search' => $search,
            'approvalEnabled' => false, 'sourceProduct' => [
                'id' => $product->id, 'name' => $product->getTranslation('name'), 'skinHash' => $ownerMap->encrypted_hash ?? '',
                'url' => url('/product/' . $product->slug . '/' . ($ownerMap->encrypted_hash ?? '')),
                'thumbnail' => $product->thumbnail_img ? uploaded_asset($product->thumbnail_img) : static_asset('assets/img/avatar-place.png'),
            ],
            'routes' => $this->sellerProductRoutes(), 'searchUrl' => route('seller.import_history', ['id' => $product->id]),
            'labels' => $this->sellerProductLabels(),
        ]);
    }


    public function create(Request $request)
    {
        if (addon_is_activated('seller_subscription')) {
            if (!seller_package_validity_check()) {
                flash(translate('Please upgrade your package.'))->warning();
                return back();
            }
        }
        return Inertia::render('Seller/Products/Form', $this->physicalProductFormProps());
    }

    private function physicalProductFormProps(): array
    {
        $all = Category::where('digital', 0)->orderBy('order_level')->get();
        $grouped = $all->groupBy('parent_id');
        $categoryNodes = function ($parentId) use (&$categoryNodes, $grouped) {
            return ($grouped->get($parentId, collect()))->map(fn ($category) => [
                'id' => $category->id, 'name' => $category->getTranslation('name'),
                'children' => $categoryNodes($category->id),
            ])->values();
        };
        $preferred = SellerCategoryPreference::where('user_id', auth()->id())->pluck('category_id')->map(fn ($id) => (int) $id)->all();
        $preferredRoots = $categoryNodes(0)->filter(fn ($category) => in_array($category['id'], $preferred, true))->values();

        $brands = Brand::with('brand_translations')->orderBy('name')->get()->map(fn ($brand) => ['id' => $brand->id, 'name' => $brand->getTranslation('name')])->values();
        $attributes = Attribute::with('attribute_translations')->orderBy('name')->get()->map(fn ($attribute) => ['id' => $attribute->id, 'name' => $attribute->getTranslation('name')])->values();
        $colors = Color::orderBy('name')->get()->map(fn ($color) => ['code' => $color->code, 'name' => $color->name])->values();
        $taxes = Tax::where('tax_status', 1)->orderBy('name')->get()->map(fn ($tax) => ['id' => $tax->id, 'name' => $tax->name])->values();
        $warranties = Warranty::with('warranty_translations')->get()->map(fn ($warranty) => ['id' => $warranty->id, 'name' => $warranty->getTranslation('text')])->values();

        return [
            'pageTitle' => translate('Add Your Product'), 'mode' => 'create', 'categories' => $preferredRoots,
            'frequentlyBoughtCategories' => $categoryNodes(0), 'brands' => $brands, 'attributes' => $attributes,
            'colors' => $colors, 'taxes' => $taxes, 'warranties' => $warranties,
            'features' => [
                'barcode' => addon_is_activated('pos_system'), 'externalLink' => get_setting('product_external_link_for_seller') == 1,
                'refund' => addon_is_activated('refund_request'), 'productShipping' => get_setting('shipping_type') == 'product_wise_shipping',
                'cashOnDelivery' => get_setting('cash_payment') == '1',
            ],
            'routes' => [
                'store' => route('seller.products.store'), 'skuCheck' => route('seller.product.checkSku'),
                'attributeValues' => route('seller.products.attribute-values'), 'variantPreview' => route('seller.products.variant-preview'),
                'relatedProducts' => route('seller.products.related-search-json'), 'notes' => route('get_notes_json'),
                'media' => route('seller.digitalproducts.media'),
            ],
            'labels' => $this->physicalProductLabels(),
        ];
    }

    private function physicalProductLabels(): array
    {
        $keys = [
            'clearTempdata' => 'Clear Tempdata', 'productInformation' => 'Product Information', 'name' => 'Product Name',
            'brand' => 'Brand', 'selectBrand' => 'Select Brand', 'unit' => 'Unit', 'unitHint' => 'Unit (e.g. KG, Pc etc)',
            'weight' => 'Weight', 'inKg' => 'In Kg', 'minimumQty' => 'Minimum Purchase Qty', 'tags' => 'Tags',
            'tagHint' => 'Type and hit enter to add a tag', 'barcode' => 'Barcode', 'images' => 'Product Images',
            'gallery' => 'Gallery Images', 'thumbnail' => 'Thumbnail Image', 'browse' => 'Browse', 'chooseFile' => 'Choose File',
            'galleryHint' => 'These images are visible in product details page gallery. Minimum dimensions required: 900px width X 900px height.',
            'thumbnailHint' => 'This image is visible in all product box. Minimum dimensions required: 195px width X 195px height.',
            'videos' => 'Product Videos', 'videoProvider' => 'Video Provider', 'videoLink' => 'Video Link',
            'variation' => 'Product Variation', 'colors' => 'Colors', 'attributes' => 'Attributes', 'chooseAttributes' => 'Choose Attributes',
            'attributeHint' => 'Choose the attributes of this product and then input values of each attribute',
            'priceStock' => 'Product price + stock', 'unitPrice' => 'Unit price', 'discountRange' => 'Discount Date Range',
            'selectDate' => 'Select Date', 'discount' => 'Discount', 'flat' => 'Flat', 'percent' => 'Percent',
            'discountType' => 'Discount type', 'taxType' => 'Tax type',
            'quantity' => 'Quantity', 'sku' => 'SKU', 'skuExists' => 'SKU already exists. Please choose another.',
            'skuCheckError' => 'Error checking SKU. Please try again.', 'externalLink' => 'External link',
            'externalLinkHint' => 'Leave it blank if you do not use external site link', 'externalButton' => 'External link button text',
            'description' => 'Product Description', 'shortDescription' => 'Short Description', 'descriptionLabel' => 'Description',
            'pdfSpecification' => 'PDF Specification', 'seo' => 'SEO Meta Tags', 'metaTitle' => 'Meta Title',
            'metaDescription' => 'Meta Description', 'metaImage' => 'Meta Image', 'refund' => 'Refund', 'refundable' => 'Refundable?',
            'refundNote' => 'Refund Note', 'selectRefundNote' => 'Select Refund Note', 'warranty' => 'Warranty',
            'hasWarranty' => 'Warranty', 'selectWarranty' => 'Select Warranty', 'warrantyNote' => 'Warranty Note',
            'selectWarrantyNote' => 'Select Warranty Note', 'frequentlyBought' => 'Frequently Bought',
            'selectProduct' => 'Select Product', 'selectCategory' => 'Select Category', 'addMore' => 'Add More',
            'searchProducts' => 'Search products', 'search' => 'Search', 'relatedHint' => 'Search your published physical products to add them here.',
            'category' => 'Category', 'productCategory' => 'Product Category',
            'selectMain' => 'Select Main', 'categoryHelp' => 'This will be used for commission based calculations and homepage category wise product Show.',
            'shipping' => 'Shipping Configuration', 'freeShipping' => 'Free Shipping', 'flatRate' => 'Flat Rate',
            'shippingCost' => 'Shipping cost', 'quantityMultiply' => 'Is Product Quantity Mulitiply',
            'adminShipping' => 'Shipping configuration is maintained by Admin.', 'lowStock' => 'Low Stock Quantity Warning',
            'stockVisibility' => 'Stock Visibility State', 'showQuantity' => 'Show Stock Quantity',
            'showText' => 'Show Stock With Text Only', 'hideStock' => 'Hide Stock', 'cashDelivery' => 'Cash On Delivery',
            'status' => 'Status', 'cashManaged' => 'Cash On Delivery activation is maintained by Admin.',
            'shippingEstimate' => 'Estimate Shipping Time', 'shippingDays' => 'Shipping Days', 'days' => 'Days',
            'tax' => 'VAT & Tax', 'uploadProduct' => 'Upload Product', 'variant' => 'Variant', 'variantPrice' => 'Variant Price',
            'photo' => 'Photo', 'selectFile' => 'Select file', 'loading' => 'Loading…', 'error' => 'Something went wrong. Please retry.',
            'remove' => 'Remove', 'close' => 'Close', 'noNotes' => 'No notes available.', 'add' => 'Add',
            'imagePicker' => 'Choose a file', 'upload' => 'Upload file', 'uploading' => 'Uploading…', 'noImages' => 'No files found.',
            'selectNote' => 'Select a note', 'textFormatting' => 'Description formatting', 'bold' => 'Bold',
            'italic' => 'Italic', 'bulletList' => 'Bullet list',
            'slug' => 'Slug', 'updateProduct' => 'Update Product',
        ];
        return array_map(fn ($value) => translate($value), $keys);
    }

    public function attributeValues(Request $request)
    {
        $request->validate(['attribute_id' => 'required|integer|exists:attributes,id']);
        return response()->json(AttributeValue::where('attribute_id', $request->integer('attribute_id'))->orderBy('value')->pluck('value')->values());
    }

    public function variantPreview(Request $request)
    {
        $request->validate([
            'colors_active' => 'nullable|boolean', 'colors' => 'nullable|array|max:40', 'colors.*' => 'string|max:32',
            'choice_no' => 'nullable|array|max:8', 'choice_no.*' => 'integer|distinct|exists:attributes,id',
            'choices' => 'nullable|array|max:8', 'choices.*' => 'array|max:50', 'choices.*.*' => 'string|max:100',
            'unit_price' => 'nullable|numeric|min:0', 'name' => 'nullable|string|max:255',
        ]);
        $options = [];
        $colorsActive = $request->boolean('colors_active') && $request->filled('colors');
        $colors = $colorsActive ? Color::whereIn('code', $request->input('colors', []))->pluck('name', 'code') : collect();
        if ($colorsActive && $colors->isNotEmpty()) $options[] = $colors->keys()->all();
        foreach ($request->input('choice_no', []) as $attributeId) {
            $values = array_values(array_filter((array) $request->input('choices.' . $attributeId, []), 'is_string'));
            $allowed = AttributeValue::where('attribute_id', $attributeId)->whereIn('value', $values)->pluck('value')->all();
            if ($allowed) $options[] = $allowed;
        }
        $combinations = $options ? (new CombinationService())->generate_combination($options) : [];
        if (count($combinations) > 256) return response()->json(['message' => translate('Too many variants. Reduce selected values.')], 422);
        $variants = collect($combinations)->map(function ($combination) use ($colorsActive, $colors) {
            $parts = array_values($combination);
            if ($colorsActive && isset($parts[0])) $parts[0] = $colors->get($parts[0], $parts[0]);
            $variant = collect($parts)->map(fn ($part) => str_replace(' ', '', $part))->implode('-');
            if ($variant === '') return null;
            return ['name' => $variant, 'key' => str_replace('.', '_', $variant)];
        })->filter()->values();
        return response()->json(['variants' => $variants, 'hasVariants' => $variants->isNotEmpty()]);
    }

    public function relatedProductOptions(Request $request)
    {
        $request->validate(['search' => 'nullable|string|max:120', 'category' => 'nullable|integer']);
        $products = $this->productService->product_search([
            'product_type' => 'physical', 'category' => $request->input('category') ?: null,
            'search_key' => $request->input('search'), 'product_id' => null,
        ]);
        return response()->json($products->map(fn ($product) => ['id' => $product->id, 'name' => $product->getTranslation('name'), 'price' => single_price($product->unit_price)])->values());
    }

    public function store(ProductRequest $request)
    {
        if (addon_is_activated('seller_subscription')) {
            if (!seller_package_validity_check()) {
                flash(translate('Please upgrade your package.'))->warning();
                return redirect()->route('seller.products');
            }
        }

        $exists = DB::table('product_stocks')->where('sku', $request->sku)->exists();

        if($exists){
            flash(translate('SKU  '.$request->sku.' already exists. Please choose another'))->warning();
            return back();
        }

        

        $product = $this->productService->store($request->except([
            '_token', 'sku', 'choice', 'tax_id', 'tax', 'tax_type', 'flash_deal_id', 'flash_discount', 'flash_discount_type'
        ]));
        $request->merge(['product_id' => $product->id]);

        ///Product categories
        $product->categories()->attach($request->category_ids);
        $this->syncProductPrimaryCategory($product, $request);
        $this->productService->syncCommissionSnapshotFromCatalog($product);

        //VAT & Tax
        if ($request->tax_id) {
            $this->productTaxService->store($request->only([
                'tax_id', 'tax', 'tax_type', 'product_id'
            ]));
        }

        //Product Stock
        $this->productStockService->store($request->only([
            'colors_active', 'colors', 'choice_no', 'unit_price', 'sku', 'current_stock', 'product_id'
        ]), $product);

        // Frequently Bought Products
        $this->frequentlyBoughtProductService->store($request->only([
            'product_id', 'frequently_bought_selection_type', 'fq_bought_product_ids', 'fq_bought_product_category_id'
        ]));

        // Product Translations
        $request->merge(['lang' => env('DEFAULT_LANGUAGE')]);
        ProductTranslation::create($request->only([
            'lang', 'name', 'unit', 'description', 'product_id'
        ]));

        if (get_setting('product_approve_by_admin') == 1) {
            $users = User::findMany(User::where('user_type', 'admin')->first()->id);
            
            $data = array();
            $data['product_type']   = 'physical';
            $data['status']         = 'pending';
            $data['product']        = $product;
            $data['notification_type_id'] = get_notification_type('seller_product_upload', 'type')->id;

            Notification::send($users, new ShopProductNotification($data));
        }

        $skin = get_product_full_skin_no(auth()->user(), $product);
                
        // Encrypt the value using Laravel's Crypt
        $encrypted = Crypt::encryptString($skin);

        // Hash the encrypted string (sha256) and encode it in base64
        $hashed = hash('sha256', $encrypted);  // You can use sha256 or another fixed-length hash
        $base64 = base64_encode($hashed);      // Encode hash to Base64 for display or storage

        // Truncate the hash to get a 10-character length (example length)
        $encryptedHash = Str::limit($base64, 10, '');

        // Create or update the ProductSellerMap
        ProductSellerMap::updateOrCreate(
            [
                'product_id' => $product->id,
                'seller_id' => auth()->user()->id,
                'source_seller_id' => $product->user_id,
                'original_skin' => !empty($skin)  ? $skin :  ''
            ],
            [
                'encrypted_hash' => !empty($skin)  ? $encryptedHash  : null,
                'encrypted_value' => !empty($skin)  ?  $encrypted : null,
                'sku' => $product->stocks ? $product->stocks[0]->sku : null,
                'imported' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        flash(translate('Product has been inserted successfully'))->success();

        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        return redirect()->route('seller.products');
    }

    public function edit(Request $request, $id)
    {
        $product = Product::with(['product_translations', 'categories', 'stocks', 'taxes', 'frequently_bought_products', 'refundNote', 'warrantyNote'])->findOrFail($id);

        if (Auth::user()->id != $product->user_id) {
            flash(translate('This product is not yours.'))->warning();
            return back();
        }

        $lang = $request->input('lang', \App::getLocale());
        $props = $this->physicalProductFormProps();
        $props['mode'] = 'edit';
        $props['pageTitle'] = translate('Update your product');
        $allCategories = Category::where('digital', 0)->orderBy('order_level')->get()->groupBy('parent_id');
        $buildCategoryTree = function ($parentId) use (&$buildCategoryTree, $allCategories) {
            return $allCategories->get($parentId, collect())->map(fn ($category) => [
                'id' => $category->id, 'name' => $category->getTranslation('name'), 'children' => $buildCategoryTree($category->id),
            ])->values();
        };
        $props['categories'] = $buildCategoryTree(0);
        $props['lang'] = $lang;
        $props['languages'] = collect(get_all_active_language())->map(fn ($language) => ['code' => $language->code, 'name' => $language->name])->values();
        $props['routes']['store'] = route('seller.products.update', $product->id);
        $props['routes']['edit'] = route('seller.products.edit', $product->id);
        $choiceOptions = collect(json_decode($product->choice_options, true) ?: []);
        $productTaxes = $product->taxes->keyBy('tax_id');
        $props['taxes'] = $props['taxes']->map(function ($tax) use ($productTaxes) {
            $existing = $productTaxes->get($tax['id']);
            return $tax + ['value' => $existing->tax ?? '0', 'type' => $existing->tax_type ?? 'amount'];
        });
        $props['record'] = [
            'id' => $product->id, 'name' => $product->getTranslation('name', $lang), 'unit' => $product->getTranslation('unit', $lang),
            'brand_id' => $product->brand_id, 'weight' => $product->weight, 'min_qty' => max(1, $product->min_qty),
            'barcode' => $product->barcode, 'photos' => $product->photos, 'thumbnail_img' => $product->thumbnail_img,
            'video_provider' => $product->video_provider, 'video_link' => $product->video_link,
            'colors' => json_decode($product->colors, true) ?: [], 'colors_active' => (bool) count(json_decode($product->colors, true) ?: []),
            'attributes' => json_decode($product->attributes, true) ?: [], 'choiceOptions' => $choiceOptions->mapWithKeys(fn ($option) => [$option['attribute_id'] => $option['values'] ?? []])->all(),
            'stocks' => $product->stocks->map(fn ($stock) => ['variant' => str_replace('.', '_', $stock->variant), 'price' => $stock->price, 'sku' => $stock->sku, 'quantity' => $stock->qty, 'image' => $stock->image])->values(),
            'unit_price' => $product->unit_price, 'date_range' => $product->discount_start_date && $product->discount_end_date ? date('d-m-Y H:i:s', $product->discount_start_date) . ' to ' . date('d-m-Y H:i:s', $product->discount_end_date) : '',
            'discount' => $product->discount, 'discount_type' => $product->discount_type,
            'current_stock' => $product->stocks->first(fn ($stock) => empty($stock->variant))?->qty ?? 0, 'sku' => $product->stocks->first(fn ($stock) => empty($stock->variant))?->sku ?? '',
            'external_link' => $product->external_link, 'external_link_btn' => $product->external_link_btn,
            'short_description' => $product->getTranslation('short_description', $lang), 'description' => $product->getTranslation('description', $lang),
            'pdf' => $product->pdf, 'meta_title' => $product->meta_title, 'meta_description' => $product->meta_description, 'meta_img' => $product->meta_img, 'slug' => $product->slug,
            'refundable' => (bool) $product->refundable, 'refund_note_id' => $product->refund_note_id, 'refund_note' => $product->refundNote?->description,
            'has_warranty' => (bool) $product->has_warranty, 'warranty_id' => $product->warranty_id, 'warranty_note_id' => $product->warranty_note_id, 'warranty_note' => $product->warrantyNote?->description,
            'tags' => collect(explode(',', (string) $product->tags))->filter()->map(fn ($tag) => ['value' => $tag])->values(),
            'categoryIds' => $product->categories->pluck('id')->map(fn ($id) => (int) $id)->all(), 'category_id' => $product->category_id,
            'frequently_bought_selection_type' => $product->frequently_bought_products->contains(fn ($item) => $item->category_id) ? 'category' : 'product',
            'fq_bought_product_category_id' => $product->frequently_bought_products->firstWhere('category_id')?->category_id,
            'selectedRelated' => $product->frequently_bought_products->map(fn ($item) => $item->frequently_bought_product)->filter()->map(fn ($item) => ['id' => $item->id, 'name' => $item->getTranslation('name'), 'price' => single_price($item->unit_price)])->values(),
            'shipping_type' => $product->shipping_type ?? 'free', 'flat_shipping_cost' => $product->shipping_cost ?? 0,
            'is_quantity_multiplied' => (bool) $product->is_quantity_multiplied, 'low_stock_quantity' => $product->low_stock_quantity ?? 1,
            'stock_visibility_state' => $product->stock_visibility_state ?? 'quantity', 'cash_on_delivery' => (bool) $product->cash_on_delivery,
            'est_shipping_days' => $product->est_shipping_days,
        ];
        $props['imageUrls'] = collect([$product->thumbnail_img, $product->meta_img, ...$product->stocks->pluck('image')->all(), ...explode(',', (string) $product->photos)])->filter()->unique()->mapWithKeys(fn ($id) => [$id => uploaded_asset($id)])->all();
        return Inertia::render('Seller/Products/Form', $props);
    }

    public function update(SellerProductUpdateRequest $request, Product $product)
    {
        // Retain the guard for callers outside FormRequest resolution.
        abort_unless($request->canUpdate($product), 403);

        DB::transaction(function () use ($request, $product) {
            // Checkout locks the product before variant rows. Take the same
            // parent lock before replacing stock rows so both operations serialize.
            $product = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->canUpdate($product), 403);
            $product = $this->productService->update($request->except([
                '_token', 'sku', 'choice', 'tax_id', 'tax', 'tax_type', 'flash_deal_id', 'flash_discount', 'flash_discount_type',
                // Identity and ownership come from the route and principal.
                'id', 'user_id', 'seller_id', 'added_by', 'product_id',
                // These inputs belong to relationship updates below.
                'category_ids', 'fq_bought_product_ids', 'fq_bought_product_category_id'
            ]), $product);

            $request->merge(['product_id' => $product->id]);

            $product->categories()->sync($request->category_ids);

            $product->stocks()->delete();
            $this->productStockService->store($request->only([
                'colors_active', 'colors', 'choice_no', 'unit_price', 'sku', 'current_stock', 'product_id'
            ]), $product);

            if ($request->tax_id) {
                $product->taxes()->delete();
                $this->productTaxService->store($request->only([
                    'tax_id', 'tax', 'tax_type', 'product_id'
                ]));
            }

            $product->frequently_bought_products()->delete();
            $this->frequentlyBoughtProductService->store($request->only([
                'product_id', 'frequently_bought_selection_type', 'fq_bought_product_ids', 'fq_bought_product_category_id'
            ]));

            ProductTranslation::updateOrCreate(
                $request->only(['lang', 'product_id']),
                $request->only(['name', 'unit', 'description'])
            );
        });

        flash(translate('Product has been updated successfully'))->success();

        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        return back();
    }

    public function sku_combination(Request $request)
    {
        $options = array();
        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $colors_active = 1;
            array_push($options, $request->colors);
        } else {
            $colors_active = 0;
        }

        $unit_price = $request->unit_price;
        $product_name = $request->name;

        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_' . $no;
                $data = array();
                foreach ($request[$name] as $key => $item) {
                    array_push($data, $item);
                }
                array_push($options, $data);
            }
        }

        $combinations = (new CombinationService())->generate_combination($options);
        return view('backend.product.products.sku_combinations', compact('combinations', 'unit_price', 'colors_active', 'product_name'));
    }

    public function sku_combination_edit(Request $request)
    {
        $product = Product::findOrFail($request->id);

        $options = array();
        if ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $colors_active = 1;
            array_push($options, $request->colors);
        } else {
            $colors_active = 0;
        }

        $product_name = $request->name;
        $unit_price = $request->unit_price;

        if ($request->has('choice_no')) {
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_' . $no;
                $data = array();
                foreach ($request[$name] as $key => $item) {
                    array_push($data, $item);
                }
                array_push($options, $data);
            }
        }

        $combinations = (new CombinationService())->generate_combination($options);
        return view('backend.product.products.sku_combinations_edit', compact('combinations', 'unit_price', 'colors_active', 'product_name', 'product'));
    }

    public function add_more_choice_option(Request $request)
    {
        $all_attribute_values = AttributeValue::with('attribute')->where('attribute_id', $request->attribute_id)->get();

        $html = '';

        foreach ($all_attribute_values as $row) {
            $html .= '<option value="' . $row->value . '">' . $row->value . '</option>';
        }

        echo json_encode($html);
    }

    public function updatePublished(Request $request)
    {
        $product = $this->findOwnedVisibilityProduct($request);
        $product->published = $request->status;
        if (addon_is_activated('seller_subscription') && $request->status == 1) {
            $shop = $product->user->shop;
            if (!seller_package_validity_check()) {
                return 2;
            }
        }
        $product->save();
        return 1;
    }

    public function updateFeatured(Request $request)
    {
        $product = $this->findOwnedVisibilityProduct($request);
        $product->seller_featured = $request->status;
        if ($product->save()) {
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
            return 1;
        }
        return 0;
    }

    private function findOwnedVisibilityProduct(Request $request): Product
    {
        $seller = $request->user();
        abort_unless($seller && $seller->user_type === 'seller', 403);

        return Product::where('user_id', $seller->id)->findOrFail($request->id);
    }

    public function duplicate($id)
    {
        $product = Product::with('stocks')->findOrFail($id);

        if (Auth::user()->id != $product->user_id) {
            flash(translate('This product is not yours.'))->warning();
            return back();
        }

        if (addon_is_activated('seller_subscription')) {
            if (!seller_package_validity_check()) {
                flash(translate('Please upgrade your package.'))->warning();
                return back();
            }
        }

        $product_new = DB::transaction(function () use ($id) {
            $source = Product::query()->with('stocks')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless((int) Auth::user()->id === (int) $source->user_id, 403);
            $copy = $this->productService->product_duplicate_store($source);
            $this->productStockService->product_duplicate_store($source->stocks, $copy);

            return $copy;
        }, 3);

        //VAT & Tax
        $this->productTaxService->product_duplicate_store($product->taxes, $product_new);

        // Product Categories
        foreach($product->product_categories as $product_category){
            ProductCategory::insert([
                'product_id' => $product_new->id,
                'category_id' => $product_category->category_id,
            ]);
        }
        
        flash(translate('Product has been duplicated successfully'))->success();
        return redirect()->route('seller.products');
    }

    public function destroy($id)
    {
        $initial = Product::findOrFail($id);
        if ((int) Auth::user()->id !== (int) $initial->user_id) {
            flash(translate('This product is not yours.'))->warning();
            return back();
        }

        DB::transaction(function () use ($id) {
            $product = Product::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless((int) Auth::user()->id === (int) $product->user_id, 403);
            $product->product_translations()->delete();
            $product->categories()->detach();
            $product->stocks()->delete();
            $product->taxes()->delete();
            $product->frequently_bought_products()->delete();
            $product->last_viewed_products()->delete();
            $product->flash_deal_products()->delete();
            deleteProductReview($product);
            Product::destroy($id);
            Cart::where('product_id', $id)->delete();
            Wishlist::where('product_id', $id)->delete();
        }, 3);

        flash(translate('Product has been deleted successfully'))->success();
        Artisan::call('view:clear');
        Artisan::call('cache:clear');
        return back();
    }
    public function imported_product_destroy($id)
    {
        $product = ProductSellerMap::where('seller_id', auth()->id())->where('imported', 1)->findOrFail($id);

        $item_skin = $product->original_skin;
        
        if ($product->destroy($id)) {
            Cart::where('skin_code', $item_skin)->delete();
            // Wishlist::where('product_id', $id)->delete();

            flash(translate('Product has been removed successfully'))->success();

            Artisan::call('view:clear');
            Artisan::call('cache:clear');

            return back();
        } else {
            flash(translate('Something went wrong'))->error();
            return back();
        }
    }

    public function bulk_imported_product_delete(Request $request)
    {
        $ids = array_values(array_unique(array_filter((array) $request->input('id', []), 'is_numeric')));
        $mappings = ProductSellerMap::where('seller_id', auth()->id())->where('imported', 1)->whereIn('id', $ids)->get();
        foreach ($mappings as $mapping) {
            Cart::where('skin_code', $mapping->original_skin)->delete();
            $mapping->delete();
        }
        return back();
    }

    public function bulk_product_delete(Request $request)
    {
        if ($request->id) {
            foreach ($request->id as $product_id) {
                $this->destroy($product_id);
            }
        }

        return 1;
    }

    public function product_search(Request $request)
    {
        $products = $this->productService->product_search($request->except(['_token']));
        return view('partials.product.product_search', compact('products'));
    }

    public function get_selected_products(Request $request){
        $products = product::whereIn('id', $request->product_ids)->get();
        return  view('partials.product.frequently_bought_selected_product', compact('products'));
    }

    public function categoriesWiseProductDiscount(Request $request){
        $sort_search =null;
        $categories = Category::orderBy('order_level', 'desc');
        if ($request->has('search')){
            $sort_search = $request->search;
            $categories = $categories->where('name', 'like', '%'.$sort_search.'%');
        }
        $categories = $categories->with('parentCategory')->paginate(15);
        return Inertia::render('Seller/Products/CategoryDiscount', [
            'pageTitle' => translate('Set CategoryWise Product Discount'), 'search' => $sort_search,
            'categories' => $categories->getCollection()->map(function ($category) {
                $parent = $category->parentCategory;
                return [
                    'id' => $category->id, 'name' => $category->getTranslation('name'), 'icon' => $category->icon ? uploaded_asset($category->icon) : null,
                    'digital' => (bool) $category->digital, 'parent' => $parent?->getTranslation('name'),
                ];
            })->values(),
            'pagination' => ['currentPage' => $categories->currentPage(), 'lastPage' => $categories->lastPage(), 'links' => $categories->linkCollection()->toArray()],
            'routes' => ['search' => route('seller.categories_wise_product_discount'), 'discount' => route('seller.set_product_discount')],
            'labels' => array_map(fn ($label) => translate($label), [
                'categories' => 'Categories', 'icon' => 'Icon', 'name' => 'Name', 'parent' => 'Parent Category', 'discount' => 'Discount', 'search' => 'Search',
                'discountRange' => 'Discount Date Range', 'action' => 'Action', 'set' => 'Set', 'selectDate' => 'Select Date',
                'confirmTitle' => 'Are you sure you want to set this discount?', 'cancel' => 'Cancel', 'confirm' => 'Confirm',
                'negativeDiscount' => 'Discount can not be less than 0', 'success' => 'Category Wise Product Discount Set Successfully',
                'error' => 'Something went wrong', 'digital' => 'Digital', 'empty' => 'No categories found.', 'previous' => 'Previous',
                'next' => 'Next', 'pagination' => 'Category pages', 'loading' => 'Saving discount…',
            ]),
        ]);
    }
    
    public function setProductDiscount(Request $request)
    {   
        $response = $this->productService->setCategoryWiseDiscount($request->except(['_token']));
        return $response;
    }

    private function syncProductPrimaryCategory(Product $product, Request $request): void
    {
        if ($request->filled('category_id')) {
            $product->category_id = (int) $request->category_id;
        } elseif (is_array($request->category_ids) && count($request->category_ids) > 0) {
            $product->category_id = (int) $request->category_ids[0];
        }

        if ($product->isDirty('category_id')) {
            $product->save();
        }
    }
}
