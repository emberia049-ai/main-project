<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminInertiaChrome;
use App\Services\SellerKycDocumentStorage;
use App\Services\SellerKycWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SellerKycController extends Controller
{
    public function index(Request $request, SellerKycWorkflow $workflow)
    {
        $this->admin('view_seller_kyc');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
        ], [
            'status.in' => 'Choose a valid KYC filter.',
        ]);

        return Inertia::render('Admin/SellerKyc/Index', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Seller KYC documents',
            'filters' => [
                'q' => (string) ($filters['q'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
            ],
            'rows' => $workflow->adminRows($filters['status'] ?? null, trim((string) ($filters['q'] ?? ''))),
            'emptyLabel' => 'No KYC documents.',
            'routes' => ['index' => route('admin.seller_kyc.index')],
        ]));
    }

    public function show(int $document, SellerKycWorkflow $workflow)
    {
        $this->admin('view_seller_kyc');

        return Inertia::render('Admin/SellerKyc/Show', array_merge(app(AdminInertiaChrome::class)->sharedProps(), [
            'pageTitle' => 'Seller KYC review',
            'document' => $workflow->detail($document),
            'notice' => session('success'),
            'routes' => [
                'index' => route('admin.seller_kyc.index'),
                'approve' => route('admin.seller_kyc.approve', $document),
                'reject' => route('admin.seller_kyc.reject', $document),
                'downloadUrl' => route('admin.seller_kyc.download_url', $document),
            ],
        ]));
    }

    public function downloadUrl(int $document, SellerKycDocumentStorage $storage)
    {
        $this->admin('view_seller_kyc');

        return response()->json(['url' => $storage->signedDownloadUrl($document)]);
    }

    public function download(int $document, SellerKycDocumentStorage $storage)
    {
        $this->admin('view_seller_kyc');

        return $storage->streamDownload($document);
    }

    public function approve(int $document, SellerKycWorkflow $workflow)
    {
        return $this->review($document, true, $workflow);
    }

    public function reject(Request $request, int $document, SellerKycWorkflow $workflow)
    {
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];

        return $this->review($document, false, $workflow, $reason);
    }

    private function review(int $document, bool $approve, SellerKycWorkflow $workflow, ?string $reason = null)
    {
        $this->admin('review_seller_kyc');
        try {
            if ($approve) {
                $workflow->approve($document, (int) auth()->id());
                $notice = 'KYC document approved.';
            } else {
                $workflow->reject($document, (int) auth()->id(), (string) $reason);
                $notice = 'KYC document rejected.';
            }
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('success', $notice);
    }

    private function admin(string $permission): void
    {
        $user = auth()->user();
        abort_unless($user && $user->user_type === 'admin' && $user->can($permission), 404);
    }
}
