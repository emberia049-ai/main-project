<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\BrandPartnerPortal;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BrandPartnerPortalController extends Controller
{
    public function products(Request $request, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Seller/Brand/Products', [
            'pageTitle' => 'Brand products',
            'rows' => $portal->products($brand, $search),
            'filters' => ['q' => $search],
            'emptyLabel' => 'No brand products.',
            'notice' => session('success'),
            'routes' => [
                'index' => route('seller.brand.products.index'),
                'store' => route('seller.brand.products.store'),
                'attributes' => url('/seller/brand/products'),
                'inquiries' => route('seller.brand.inquiries.index'),
            ],
        ]);
    }

    public function storeProduct(Request $request, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();
        $id = $portal->createProduct($brand, (string) $request->input('name'), (string) $request->input('unit'), $request->input('description'));

        return redirect()->route('seller.brand.products.attributes', $id)->with('success', 'Brand product created.');
    }

    public function attributes(int $product, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();

        return Inertia::render('Seller/Brand/Attributes', [
            'pageTitle' => 'Canonical attributes',
            'product' => $portal->attributes($brand, $product),
            'notice' => session('success'),
            'routes' => [
                'products' => route('seller.brand.products.index'),
                'update' => route('seller.brand.products.attributes.update', $product),
            ],
        ]);
    }

    public function updateAttributes(Request $request, int $product, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();
        $portal->updateAttributes($brand, $product, (string) $request->input('name'), (string) $request->input('unit'), $request->input('description'), $request->input('category_id'));

        return redirect()->route('seller.brand.products.attributes', $product)->with('success', 'Canonical attributes saved.');
    }

    public function inquiries(Request $request, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Seller/Brand/Inquiries', [
            'pageTitle' => 'B2B inquiries',
            'view' => 'list',
            'rows' => $portal->inquiries($brand, $search),
            'inquiry' => null,
            'filters' => ['q' => $search],
            'emptyLabel' => 'No B2B inquiries.',
            'notice' => session('success'),
            'routes' => [
                'index' => route('seller.brand.inquiries.index'),
                'products' => route('seller.brand.products.index'),
            ],
        ]);
    }

    public function showInquiry(int $inquiry, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();

        return Inertia::render('Seller/Brand/Inquiries', [
            'pageTitle' => 'B2B inquiry',
            'view' => 'detail',
            'rows' => [],
            'inquiry' => $portal->inquiry($brand, $inquiry),
            'filters' => ['q' => ''],
            'emptyLabel' => 'No B2B inquiries.',
            'notice' => session('success'),
            'routes' => [
                'index' => route('seller.brand.inquiries.index'),
                'reply' => route('seller.brand.inquiries.reply', $inquiry),
                'products' => route('seller.brand.products.index'),
            ],
        ]);
    }

    public function reply(Request $request, int $inquiry, BrandPartnerPortal $portal)
    {
        $brand = $this->brand();
        $portal->reply($brand, $inquiry, (string) $request->input('reply'));

        return redirect()->route('seller.brand.inquiries.show', $inquiry)->with('success', 'Inquiry response saved.');
    }

    private function brand(): int
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'seller' && $user->seller_type === 'brand_partner' && ! $user->banned, 404);

        return (int) $user->id;
    }
}
