<?php

namespace App\Http\Controllers;

use App\Services\BrandPartnerPortal;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerBrandInquiryController extends Controller
{
    public function create(Request $request)
    {
        $this->customer();

        return Inertia::render('Customer/BrandInquiries/Show', [
            'pageTitle' => 'B2B inquiry',
            'view' => 'create',
            'inquiry' => null,
            'productId' => (string) $request->query('product', ''),
            'notice' => null,
            'routes' => ['store' => route('customer.brand_inquiries.store')],
        ]);
    }

    public function store(Request $request, BrandPartnerPortal $portal)
    {
        $customer = $this->customer();
        $id = $portal->createInquiry(
            $customer,
            (int) $request->input('product'),
            $request->input('quantity'),
            (string) $request->input('contact'),
            (string) $request->input('required_date'),
            $request->input('note')
        );

        return redirect()->route('customer.brand_inquiries.show', $id)->with('success', 'B2B inquiry sent.');
    }

    public function show(int $inquiry, BrandPartnerPortal $portal)
    {
        $customer = $this->customer();

        return Inertia::render('Customer/BrandInquiries/Show', [
            'pageTitle' => 'B2B inquiry',
            'view' => 'detail',
            'inquiry' => $portal->customerInquiry($customer, $inquiry),
            'productId' => '',
            'notice' => session('success'),
            'routes' => ['store' => route('customer.brand_inquiries.store')],
        ]);
    }

    private function customer(): int
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'customer' && ! $user->banned, 404);

        return (int) $user->id;
    }
}
