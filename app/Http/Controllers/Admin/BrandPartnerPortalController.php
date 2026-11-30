<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\BrandPartnerPortal;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BrandPartnerPortalController extends Controller
{
    public function activity(Request $request, BrandPartnerPortal $portal)
    {
        $this->admin();
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Admin/BrandPartners/Activity', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Brand partner activity',
            'rows' => $portal->activity($search),
            'filters' => ['q' => $search],
            'emptyLabel' => 'No brand partners.',
            'routes' => [
                'index' => route('admin.brand_partners.index'),
                'inquiries' => route('admin.brand_inquiries.index'),
            ],
        ]));
    }

    public function inquiries(Request $request, BrandPartnerPortal $portal)
    {
        $this->admin();
        $search = trim((string) $request->query('q', ''));

        return Inertia::render('Admin/BrandPartners/Inquiries', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Brand partner inquiries',
            'view' => 'list',
            'rows' => $portal->adminInquiries($search),
            'inquiry' => null,
            'filters' => ['q' => $search],
            'emptyLabel' => 'No brand inquiries.',
            'routes' => [
                'index' => route('admin.brand_inquiries.index'),
                'activity' => route('admin.brand_partners.index'),
            ],
        ]));
    }

    public function showInquiry(int $inquiry, BrandPartnerPortal $portal)
    {
        $this->admin();

        return Inertia::render('Admin/BrandPartners/Inquiries', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Brand partner inquiry',
            'view' => 'detail',
            'rows' => [],
            'inquiry' => $portal->adminInquiry($inquiry),
            'filters' => ['q' => ''],
            'emptyLabel' => 'No brand inquiries.',
            'routes' => [
                'index' => route('admin.brand_inquiries.index'),
                'activity' => route('admin.brand_partners.index'),
            ],
        ]));
    }

    private function admin(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin', 404);
    }
}
