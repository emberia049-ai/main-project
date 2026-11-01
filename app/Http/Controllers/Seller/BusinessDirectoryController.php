<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BusinessDirectory;
use Illuminate\Support\Facades\Auth;
use App\Models\City;
use App\Models\Category;
use App\Models\Brand;
use App\Models\SellerCategoryPreference;
use Inertia\Inertia;

// use App\Models\BusinessDirectory;
class BusinessDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $query = BusinessDirectory::where('user_id', Auth::id())->orderBy('created_at', 'DESC');

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('phone')) {
            $query->where('phone', 'like', '%' . $request->phone . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('ownership_type')) {
            $query->where('ownership_type', $request->ownership_type);
        }

        if ($request->filled('business_type')) {
            $query->where('business_type', $request->business_type);
        }

        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        if ($request->filled('trust_level')) {
            $query->where('trust_level', $request->trust_level);
        }
        $category_ids =  SellerCategoryPreference::where('user_id', auth()->user()->id)->pluck('category_id');
        $categories = Category::whereIn('id', $category_ids)->with('childrenCategories.childrenCategories')->get();
        $brands = Brand::all();
        $cities = City::where('state_id', 2728)->get();

        $business_directory = $query->with(['brand', 'category', 'city'])->paginate(10)->appends($request->query());
        $items = $business_directory->getCollection()->map(static function (BusinessDirectory $item): array {
            $sheetScheme = strtolower((string) parse_url((string) $item->google_sheet_url, PHP_URL_SCHEME));
            return [
                'id' => $item->id, 'name' => $item->name, 'phone' => $item->phone,
                'whatsapp' => $item->whatsapp_no, 'designation' => $item->designation,
                'company' => $item->company, 'brand' => $item->brand?->name,
                'category' => $item->category?->name, 'businessType' => $item->business_type,
                'ownershipType' => $item->ownership_type, 'city' => $item->city?->name,
                'area' => $item->area, 'trustLevel' => (int) $item->trust_level,
                'notesUrl' => $item->notes ? asset('storage/' . ltrim($item->notes, '/')) : null,
                'sheetUrl' => in_array($sheetScheme, ['https', 'http'], true) ? $item->google_sheet_url : null,
            ];
        })->values();

        return Inertia::render('Seller/BusinessDirectory/Index', [
            'pageTitle' => translate('Business Directory'),
            'sellerContext' => $this->sellerContext(),
            'items' => $items,
            'filters' => $request->only(['name', 'phone', 'category_id', 'brand_id', 'ownership_type', 'business_type', 'city_id', 'trust_level']),
            'options' => [
                'categories' => $categories->map(fn (Category $category): array => $this->categoryOption($category))->values(),
                'brands' => $brands->map(static fn (Brand $brand): array => ['id' => $brand->id, 'name' => $brand->getTranslation('name')])->values(),
                'cities' => $cities->map(static fn (City $city): array => ['id' => $city->id, 'name' => $city->name])->values(),
            ],
            'pagination' => ['lastPage' => $business_directory->lastPage(), 'total' => $business_directory->total(), 'links' => $business_directory->linkCollection()->map(static fn ($link): array => [
                'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'url' => $link['url'], 'active' => (bool) $link['active'],
            ])->values()],
            'routes' => [
                'index' => route('seller.business-directory.index'), 'create' => route('seller.business-directory.create'),
                'export' => route('seller.business-directory.export'),
                'editBase' => url('/seller/business-directory/edit'), 'deleteBase' => url('/seller/business-directory'),
                'store' => route('seller.business-directory.store'), 'updateBase' => url('/seller/business-directory/update'),
                'dashboard' => route('seller.dashboard'), 'marketplace' => route('seller.market'),
                'products' => route('seller.products'), 'imports' => route('seller.imported_products'),
                'orders' => route('seller.orders.index'), 'shop' => route('seller.shop.index'), 'logout' => route('logout'),
            ],
            'labels' => $this->directoryLabels(),
        ]);
    }


    public function create()
    {

       $category_ids =  SellerCategoryPreference::where('user_id', auth()->user()->id)->pluck('category_id');

        return Inertia::render('Seller/BusinessDirectory/Form', [
            'pageTitle' => translate('Add Business'), 'mode' => 'create', 'record' => null,
            'sellerContext' => $this->sellerContext(),
            'routes' => $this->directoryRoutes(),
            'cities' => City::where('state_id', 2728)->get()->map(static fn (City $city): array => ['id' => $city->id, 'name' => $city->name])->values(),
            'categories' => Category::whereIn('id', $category_ids)->with('childrenCategories.childrenCategories')->get()->map(fn (Category $category): array => $this->categoryOption($category))->values(),
            'brands' => Brand::all()->map(static fn (Brand $brand): array => ['id' => $brand->id, 'name' => $brand->getTranslation('name')])->values(),
            'businessTypes' => ['Manufacturer', 'Exporter', 'Importer', 'Distributor', 'Wholeseller', 'Dealer', 'Agent', 'Shopkeeper', 'Trader', 'Service Provider'],
            'ownershipTypes' => ['Sole Proprietor', 'Partnership', 'SMC Pvt Ltd', 'Pvt Ltd', 'Public Ltd'],
            'labels' => $this->directoryLabels(),
        ]);
    }
    
    public function export()
    {
        $business_directory = BusinessDirectory::where('user_id', auth()->id())->get();

        $csvFileName = 'Business Directory ' . now()->format('Y-m-d h:i:s') . '.csv';

        $headers = [
            "Content-Type" => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
        ];

        $callback = function () use ($business_directory) {
            $file = fopen('php://output', 'w');

            // Add CSV Header
            fputcsv($file, [
                'ID', 'Name', 'Phone', 'WhatsApp No', 'Designation', 
                'Business Name', 'Product Brand', 'Product Category', 
                'Business Type', 'Ownership Type', 'City', 'Area', 
                'Trust Level', 'Google Sheet'
            ]);

            // Add Data Rows
            foreach ($business_directory as $item) {
                fputcsv($file, [
                    $item->id,
                    $item->name,
                    $item->phone,
                    $item->whatsapp_no,
                    $item->designation,
                    $item->company,
                    optional($item->brand)->name,
                    optional($item->category)->name,
                    $item->business_type,
                    $item->ownership_type,
                    optional($item->city)->name,
                    $item->area,
                    str_repeat('⭐️', $item->trust_level),
                    $item->google_sheet_url ?: 'N/A'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'whatsapp_no' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'city_id' => 'required|exists:cities,id',
            'area' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'business_type' => 'required|string|max:255',
            'ownership_type' => 'required|string|max:255',
            'google_sheet_url' => 'nullable|url',
            'trust_level' => 'required|integer|min:1|max:5',
            'notes' => 'nullable|file|mimes:pdf,doc,docx,txt|max:2048', 
            'brand_id' => 'required|exists:brands,id',
            
        ]);
        $notesPath = null;
        if ($request->hasFile('notes')) {
            $notesPath = $request->file('notes')->store('business_notes', 'public');
        }

        BusinessDirectory::create([
            'user_id' => Auth::id(),
            'name' => $request->name,
            'phone' => $request->phone,
            'whatsapp_no' => $request->whatsapp_no,
            'designation' => $request->designation,
            'company' => $request->company,
            'city_id' => $request->city_id,
            'area' => $request->area,
            'category_id' => $request->category_id,
            'brand_id' => $request->brand_id,
            'business_type' => $request->business_type,
            'ownership_type' => $request->ownership_type,
            'google_sheet_url' => $request->google_sheet_url,
            'trust_level' => $request->trust_level,
            'notes' => $notesPath, // Store the file path
        ]);


        return redirect()->route('seller.business-directory.index')->with('success', 'Added successfully.');
    }

    public function destroy($business_directory)
    {
        $business_directory = BusinessDirectory::where('user_id', Auth::id())->findOrFail($business_directory);
        $business_directory->delete();
        return redirect()->route('seller.business-directory.index')->with('success', 'Deleted successfully.');
    }

    public function edit($id)
    {
        $business_directory = BusinessDirectory::where('user_id', Auth::id())->findOrFail($id);
        $cities = City::where('state_id', 2728)->get();
        $categories = Category::all();
        $brands = Brand::all();

        return Inertia::render('Seller/BusinessDirectory/Form', [
            'pageTitle' => translate('Edit Business'), 'mode' => 'edit',
            'sellerContext' => $this->sellerContext(),
            'routes' => $this->directoryRoutes(),
            'record' => [
                'id' => $business_directory->id, 'name' => $business_directory->name,
                'phone' => $business_directory->phone, 'whatsapp_no' => $business_directory->whatsapp_no,
                'designation' => $business_directory->designation, 'company' => $business_directory->company, 'city_id' => $business_directory->city_id,
                'area' => $business_directory->area, 'category_id' => $business_directory->category_id,
                'brand_id' => $business_directory->brand_id, 'business_type' => $business_directory->business_type,
                'ownership_type' => $business_directory->ownership_type,
                'trust_level' => (int) $business_directory->trust_level, 'notes' => $business_directory->notes,
                'google_sheet_url' => $business_directory->google_sheet_url,
            ],
            'cities' => $cities->map(static fn (City $city): array => ['id' => $city->id, 'name' => $city->name])->values(),
            'categories' => $categories->map(static fn (Category $category): array => ['id' => $category->id, 'name' => $category->getTranslation('name')])->values(),
            'brands' => $brands->map(static fn (Brand $brand): array => ['id' => $brand->id, 'name' => $brand->getTranslation('name')])->values(),
            'businessTypes' => ['manufacturer', 'exporter', 'importer', 'distributor'],
            'ownershipTypes' => [],
            'labels' => $this->directoryLabels(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:255',
            'whatsapp_no' => 'nullable|string|max:255',
            'company' => 'nullable|string|max:255',
            'city_id' => 'required|exists:cities,id',
            'area' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'business_type' => 'nullable|string|max:255',
            'trust_level' => 'required|integer|min:1|max:5',
            'notes' => 'nullable|file|max:2048',
            'google_sheet_url' => 'nullable|url',
        ]);

        $business_directory = BusinessDirectory::where('user_id', Auth::id())->findOrFail($id);
        
        // Handle File Upload
        if ($request->hasFile('notes')) {
            $notesPath = $request->file('notes')->store('business_notes', 'public');
            $business_directory->notes = $notesPath;
        }

        // Update Business Info
        $business_directory->update($request->except(['notes', 'user_id', '_token', '_method']));

        return redirect()->route('seller.business-directory.index')->with('success', 'Business updated successfully.');
    }

    private function directoryLabels(): array
    {
        return [
            'dashboard' => translate('Dashboard'), 'businessDirectory' => translate('Business Directory'),
            'marketplace' => translate('Marketplace'), 'products' => translate('Products'),
            'imports' => translate('My Imports'), 'orders' => translate('Orders'), 'shop' => translate('Shop Settings'),
            'menuSearch' => translate('Search in menu'), 'filter' => translate('Filter'), 'reset' => translate('Reset'),
            'export' => translate('Export CSV'), 'addItem' => translate('Add Item'), 'edit' => translate('Edit'),
            'delete' => translate('Delete'), 'confirmDelete' => translate('Are you sure you want to delete this?'),
            'id' => translate('ID'), 'name' => translate('Name'), 'phone' => translate('Contact No'),
            'whatsapp' => translate('WhatsApp No'), 'designation' => translate('Designation'),
            'company' => translate('Business Name'), 'brand' => translate('Brand'), 'category' => translate('Product Category'),
            'businessType' => translate('Business Type'), 'ownershipType' => translate('Ownership Type'),
            'city' => translate('City'), 'area' => translate('Area'), 'trustLevel' => translate('Trust Level'),
            'notes' => translate('Document Notes'), 'googleSheet' => translate('Google Sheet'), 'actions' => translate('Actions'),
            'selectCategory' => translate('Select category'), 'selectBrand' => translate('Select brand'),
            'selectCity' => translate('Select city'), 'searchName' => translate('Search by Name'),
            'searchPhone' => translate('Search by Phone'), 'save' => translate('Save'),
            'update' => translate('Update Business'), 'uploadNotes' => translate('Upload Notes'),
            'viewFile' => translate('View File'), 'currentFile' => translate('Current File'),
            'empty' => translate('No business directory entries match these filters.'),
            'required' => translate('Required'), 'close' => translate('Close'), 'pagination' => translate('Business directory pages'),
            'sellerNavigation' => translate('Seller navigation'), 'skipToContent' => translate('Skip to main content'),
            'shopSettings' => translate('Shop Settings'), 'verificationRequired' => translate('Seller verification is required.'),
            'logout' => translate('Log out'), 'selectBusinessType' => translate('Select Business Type'),
            'selectOwnershipType' => translate('Select Ownership Type'), 'reviewErrors' => translate('Please review the form errors.'),
            'fileLimit' => translate('PDF, DOC, DOCX or TXT; up to 2 MB.'), 'cancel' => translate('Cancel'),
        ];
    }

    private function categoryOption(Category $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->getTranslation('name'),
            'children' => $category->childrenCategories->map(static fn (Category $child): array => [
                'id' => $child->id,
                'name' => $child->getTranslation('name'),
                'children' => $child->childrenCategories->map(static fn (Category $subChild): array => [
                    'id' => $subChild->id,
                    'name' => $subChild->getTranslation('name'),
                    'children' => [],
                ])->values(),
            ])->values(),
        ];
    }

    private function sellerContext(): array
    {
        $user = Auth::user();
        $shop = $user?->shop;
        return [
            'name' => $shop?->name ?: $user?->name,
            'email' => $user?->email,
            'logoUrl' => $shop?->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
            'type' => $user?->seller_type,
            'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'businessDirectoryEnabled' => (int) ($user?->business_directory_flag ?? 0) === 1,
        ];
    }

    private function directoryRoutes(): array
    {
        return [
            'index' => route('seller.business-directory.index'), 'create' => route('seller.business-directory.create'),
            'export' => route('seller.business-directory.export'),
            'editBase' => url('/seller/business-directory/edit'), 'deleteBase' => url('/seller/business-directory'),
            'store' => route('seller.business-directory.store'), 'updateBase' => url('/seller/business-directory/update'),
            'dashboard' => route('seller.dashboard'), 'marketplace' => route('seller.market'),
            'products' => route('seller.products'), 'imports' => route('seller.imported_products'),
            'orders' => route('seller.orders.index'), 'shop' => route('seller.shop.index'), 'logout' => route('logout'),
        ];
    }
}
