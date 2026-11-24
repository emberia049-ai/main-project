<?php

namespace App\Http\Controllers\Seller;

use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\ShopVerificationNotification;
use Auth;
use Illuminate\Support\Facades\Notification;
use App\Models\Upload;
use App\Services\CatalogModeration;
use App\Services\SellerOnboarding;
use Inertia\Inertia;

class ShopController extends Controller
{
    public function index()
    {
        $shop = Auth::user()->shop;
        abort_unless($shop, 404);
        $imageIds = collect([$shop->logo, $shop->top_banner_image])
            ->merge(json_decode($shop->slider_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banner_full_width_1_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banners_half_width_images ?: '[]', true) ?: [])
            ->merge(json_decode($shop->banner_full_width_2_images ?: '[]', true) ?: [])
            ->filter()->unique()->values();

        return Inertia::render('Seller/Shop/Settings', [
            'pageTitle' => translate('Shop Settings'),
            'sellerContext' => $this->sellerContext(),
            'routes' => $this->routes(),
            'shop' => [
                'id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug, 'address' => $shop->address,
                'phone' => $shop->phone, 'shippingCost' => $shop->shipping_cost, 'metaTitle' => $shop->meta_title,
                'metaDescription' => $shop->meta_description, 'logo' => $shop->logo,
                'pickupLongitude' => $shop->delivery_pickup_longitude, 'pickupLatitude' => $shop->delivery_pickup_latitude,
                'topBannerImage' => $shop->top_banner_image, 'topBannerLink' => $shop->top_banner_link,
                'sliderImages' => json_decode($shop->slider_images ?: '[]', true) ?: [],
                'sliderLinks' => json_decode($shop->slider_links ?: '[]', true) ?: [],
                'wideOneImages' => json_decode($shop->banner_full_width_1_images ?: '[]', true) ?: [],
                'wideOneLinks' => json_decode($shop->banner_full_width_1_links ?: '[]', true) ?: [],
                'halfWidthImages' => json_decode($shop->banners_half_width_images ?: '[]', true) ?: [],
                'halfWidthLinks' => json_decode($shop->banners_half_width_links ?: '[]', true) ?: [],
                'wideTwoImages' => json_decode($shop->banner_full_width_2_images ?: '[]', true) ?: [],
                'wideTwoLinks' => json_decode($shop->banner_full_width_2_links ?: '[]', true) ?: [],
                'facebook' => $shop->facebook, 'instagram' => $shop->instagram, 'twitter' => $shop->twitter,
                'google' => $shop->google, 'youtube' => $shop->youtube,
            ],
            'imageUrls' => Upload::whereIn('id', $imageIds)->get()->mapWithKeys(static fn (Upload $upload): array => [$upload->id => uploaded_asset($upload->id)]),
            'features' => [
                'sellerShipping' => get_setting('shipping_type') == 'seller_wise_shipping',
                'deliveryPickup' => addon_is_activated('delivery_boy'),
                'googleMap' => (int) get_setting('google_map') === 1,
            ],
            'mapApiKey' => env('MAP_API_KEY'),
            'mapDefaults' => [
                'latitude' => is_numeric(get_setting('google_map_latitude')) ? (float) get_setting('google_map_latitude') : -33.8688,
                'longitude' => is_numeric(get_setting('google_map_longtitude')) ? (float) get_setting('google_map_longtitude') : 151.2195,
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function media()
    {
        $files = Upload::where('user_id', Auth::id())->where('type', 'image')->latest()->limit(60)->get();
        return response()->json($files->map(static fn (Upload $file): array => [
            'id' => $file->id, 'name' => $file->file_original_name . '.' . $file->extension,
            'url' => uploaded_asset($file->id),
        ])->values());
    }

    public function update(Request $request)
    {
        if ($request->hasAny(SellerOnboarding::FORBIDDEN_FIELDS)) {
            abort(403);
        }

        $shop = Auth::user()->shop;
        abort_unless($shop && (int) $shop->id === (int) $request->shop_id, 404);

        if ($request->has('name') && $request->has('address')) {
            if ($request->has('shipping_cost')) {
                $shop->shipping_cost = $request->shipping_cost;
            }

            $shop->name             = $request->name;
            $shop->address          = $request->address;
            $shop->phone            = $request->phone;
            $shop->slug             = preg_replace('/\s+/', '-', $request->name) . '-' . $shop->id;
            $shop->meta_title       = $request->meta_title;
            $shop->meta_description = $request->meta_description;
            $shop->logo             = $request->logo;
        }

        if ($request->has('delivery_pickup_longitude') && $request->has('delivery_pickup_latitude'))
        {
            $shop->delivery_pickup_longitude    = $request->delivery_pickup_longitude;
            $shop->delivery_pickup_latitude     = $request->delivery_pickup_latitude;
        } 
        elseif ($request->has('facebook') || $request->has('google') || $request->has('twitter') ||$request->has('youtube') || $request->has('instagram'))
        {
            $shop->facebook = $request->facebook;
            $shop->instagram = $request->instagram;
            $shop->google = $request->google;
            $shop->twitter = $request->twitter;
            $shop->youtube = $request->youtube;
        }

        if ($shop->save()) {
            flash(translate('Your Shop has been updated successfully!'))->success();
            return back();
        }

        flash(translate('Sorry! Something went wrong.'))->error();
        return back();
    }

    public function bannerUpdate(Request $request){
        $shop = Auth::user()->shop;
        abort_unless($shop && (int) $shop->id === (int) $request->shop_id, 404);
        $shop->top_banner_image     = $request->top_banner_image;
        $shop->top_banner_link      = $request->top_banner_link;
        $shop->slider_images        = $request->slider_images;
        $shop->slider_links         = $request->slider_links;
        $shop->banner_full_width_1_images   = $request->banner_full_width_1_images;
        $shop->banner_full_width_1_links    = $request->banner_full_width_1_links;
        $shop->banners_half_width_images    = $request->banners_half_width_images;
        $shop->banners_half_width_links     = $request->banners_half_width_links;
        $shop->banner_full_width_2_images   = $request->banner_full_width_2_images;
        $shop->banner_full_width_2_links    = $request->banner_full_width_2_links;
        if ($shop->save()) {
            flash(translate('Your Shop banners has been updated successfully!'))->success();
            return back();
        }

        flash(translate('Sorry! Something went wrong.'))->error();
        return back();
    }

    public function verify_form()
    {
        if (Auth::user()->shop->verification_info == null) {
            $shop = Auth::user()->shop;
            $elements = collect(json_decode(get_setting('verification_form') ?: '[]') ?: [])->map(static fn ($element, $key): array => [
                'key' => (int) $key, 'type' => $element->type, 'label' => $element->label,
                'options' => isset($element->options) ? (json_decode($element->options, true) ?: []) : [],
            ])->values()->all();
            return Inertia::render('Seller/Shop/VerifyForm', [
                'pageTitle' => translate('Shop Verification'),
                'shopSlug' => $shop->slug,
                'visitUrl' => route('shop.visit', $shop->slug),
                'elements' => $elements,
                'routes' => ['store' => route('seller.shop.verify.store')],
                'labels' => array_map(static fn ($v): string => translate($v), ['visitShop' => 'Visit Shop', 'verificationInfo' => 'Verification info', 'chooseFile' => 'Choose file', 'apply' => 'Apply']),
            ]);
        } else {
            flash(translate('Sorry! You have sent verification request already.'))->error();
            return back();
        }
    }

    public function verify_form_store(Request $request)
    {
        $data = array();
        $i = 0;
        foreach (json_decode(BusinessSetting::where('type', 'verification_form')->first()->value) as $key => $element) {
            $item = array();
            if ($element->type == 'text') {
                $item['type'] = 'text';
                $item['label'] = $element->label;
                $item['value'] = $request['element_' . $i];
            } elseif ($element->type == 'select' || $element->type == 'radio') {
                $item['type'] = 'select';
                $item['label'] = $element->label;
                $item['value'] = $request['element_' . $i];
            } elseif ($element->type == 'multi_select') {
                $item['type'] = 'multi_select';
                $item['label'] = $element->label;
                $item['value'] = json_encode($request['element_' . $i]);
            } elseif ($element->type == 'file') {
                $item['type'] = 'file';
                $item['label'] = $element->label;
                $item['value'] = $request['element_' . $i]->store('uploads/verification_form');
            }
            array_push($data, $item);
            $i++;
        }
        $shop = Auth::user()->shop;
        $shop->verification_info = json_encode($data);
        if ($shop->save()) {
            $users = User::findMany([User::where('user_type', 'admin')->first()->id]);
            $data = array();
            $data['shop'] = $shop;
            $data['status'] = 'submitted';
            $data['notification_type_id'] = get_notification_type('shop_verify_request_submitted', 'type')->id;
            Notification::send($users, new ShopVerificationNotification($data));
            
            flash(translate('Your shop verification request has been submitted successfully!'))->success();
            return redirect()->route('seller.dashboard');
        }

        flash(translate('Sorry! Something went wrong.'))->error();
        return back();
    }

    public function show()
    {
    }

    private function sellerContext(): array
    {
        $user = Auth::user();
        $shop = $user?->shop;
        $moderation = app(CatalogModeration::class);
        return [
            'name' => $shop?->name ?: $user?->name, 'email' => $user?->email,
            'logoUrl' => $shop?->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
            'type' => $user?->seller_type, 'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'profileState' => $shop ? $moderation->sellerState($shop) : 'pending',
            'profileRejectionReason' => $shop ? $moderation->sellerReason($shop) : null,
            'businessDirectoryEnabled' => (int) ($user?->business_directory_flag ?? 0) === 1,
        ];
    }

    private function routes(): array
    {
        return [
            'index' => route('seller.business-directory.index'), 'dashboard' => route('seller.dashboard'),
            'marketplace' => route('seller.market'), 'products' => route('seller.products'),
            'imports' => route('seller.imported_products'), 'orders' => route('seller.orders.index'),
            'shop' => route('seller.shop.index'), 'logout' => route('logout'),
            'update' => route('seller.shop.update'), 'bannerUpdate' => route('seller.shop.banner.update'),
            'visit' => route('shop.visit', Auth::user()->shop->slug), 'media' => route('seller.shop.media'),
        ];
    }

    private function labels(): array
    {
        $keys = [
            'dashboard' => 'Dashboard', 'businessDirectory' => 'Business Directory', 'marketplace' => 'Marketplace',
            'products' => 'Products', 'imports' => 'My Imports', 'orders' => 'Orders', 'shopSettings' => 'Shop Settings',
            'menuSearch' => 'Search in menu', 'sellerNavigation' => 'Seller navigation', 'skipToContent' => 'Skip to main content',
            'verificationRequired' => 'Seller verification is required.', 'logout' => 'Log out', 'visitShop' => 'Visit Shop',
            'basicInfo' => 'Basic Info', 'shopName' => 'Shop Name', 'shopLogo' => 'Shop Logo', 'browse' => 'Choose image',
            'shopPhone' => 'Shop Phone', 'shopAddress' => 'Shop Address', 'shippingCost' => 'Shipping Cost',
            'metaTitle' => 'Meta Title', 'metaDescription' => 'Meta Description', 'save' => 'Save', 'pickup' => 'Delivery Boy Pickup Point',
            'longitude' => 'Longitude', 'latitude' => 'Latitude', 'bannerSettings' => 'Banner Settings', 'topBanner' => 'Top Banner (1920x360)',
            'sliderBanners' => 'Slider Banners (1500x450)', 'wideOne' => 'Banner Full width 1',
            'halfWidth' => 'Banners half width (2 Equal Banners)', 'wideTwo' => 'Banner Full width 2',
            'addNew' => 'Add New', 'remove' => 'Remove', 'link' => 'Destination URL', 'socialLinks' => 'Social Media Links',
            'facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'Twitter', 'google' => 'Google',
            'youtube' => 'YouTube', 'insertHttps' => 'Insert link with https', 'uploadImage' => 'Upload image',
            'selectImage' => 'Select image', 'clearImage' => 'Remove image', 'imageLibrary' => 'Your image library', 'noImages' => 'No images available',
            'uploading' => 'Uploading…', 'imageUploadFailed' => 'Image upload failed. Please try again.',
            'bannerCropNote' => 'Some devices may crop the banner to fit its height.',
            'mapCoordinates' => 'Search for a location, move the marker, or enter coordinates directly.',
            'noBanners' => 'No banners in this group yet.', 'close' => 'Close',
            'searchLocation' => 'Search pickup location', 'pickupMap' => 'Pickup point map',
        ];
        return array_map(static fn (string $label): string => translate($label), $keys);
    }
}
