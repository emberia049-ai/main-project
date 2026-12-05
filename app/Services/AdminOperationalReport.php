<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AdminOperationalReport
{
    public function filters(Request $request): array
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'section' => ['nullable', 'in:sellers,products,orders,payments'],
            'status' => ['nullable', 'string', 'max:40'],
        ], [
            'section.in' => 'Choose a valid report filter.',
            'q.max' => 'Choose a valid report filter.',
        ]);

        $section = (string) ($data['section'] ?? '');
        $status = (string) ($data['status'] ?? '');
        $allowed = [
            '' => [''],
            'sellers' => ['', 'pending', 'approved', 'rejected', 'suspended', 'active'],
            'products' => ['', 'pending', 'approved', 'rejected', 'published'],
            'orders' => ['', 'pending', 'confirmed', 'on_the_way', 'delivered', 'cancelled'],
            'payments' => ['', 'pending', 'paid', 'failed', 'cancelled'],
        ];
        if (!in_array($status, $allowed[$section], true)) {
            throw ValidationException::withMessages(['status' => 'Choose a valid report filter.']);
        }

        return [
            'q' => trim((string) ($data['q'] ?? '')),
            'section' => $section,
            'status' => $status,
        ];
    }

    public function lines(): array
    {
        $mode = app(CommissionResolverService::class)->isProductWiseMode() ? 'Product-Wise' : 'Category/Seller';
        $payments = $this->paymentCounts();

        return [
            'sellers' => [
                'Total sellers '.$this->sellerUsers()->count(),
                'Active sellers '.$this->activeSellers(),
                'Pending sellers '.$this->pendingShops(),
                'Suspended sellers '.$this->sellerUsers()->where('banned', 1)->count(),
            ],
            'products' => [
                'Total products '.DB::table('products')->count(),
                'Approved products '.DB::table('products')->where('approved', 1)->count(),
                'Published products '.DB::table('products')->where('published', 1)->count(),
                'Pending products '.$this->pendingProducts(),
                'Imported listings '.DB::table('product_seller_map')->where('imported', 1)->count(),
            ],
            'orders' => [
                'Total orders '.DB::table('orders')->count(),
                'Pending orders '.$this->orders('pending'),
                'Confirmed orders '.$this->orders('confirmed'),
                'On the way orders '.$this->orders('on_the_way'),
                'Delivered orders '.$this->orders('delivered'),
                'Cancelled orders '.$this->orders('cancelled'),
            ],
            'payments' => [
                'Total payment intents '.$payments['total'],
                'Pending payment intents '.$payments['pending'],
                'Paid payment intents '.$payments['paid'],
                'Failed payment intents '.$payments['failed'],
                'Cancelled payment intents '.$payments['cancelled'],
            ],
            'moderation' => [
                'Pending moderation products '.$this->pendingProducts(),
                'Approved moderation products '.DB::table('products')->where('approved', 1)->count(),
                'Rejected moderation products '.$this->rejectedProducts(),
                'Pending moderation sellers '.$this->pendingShops(),
                'Approved moderation sellers '.DB::table('shops')->where('verification_status', 1)->count(),
                'Suspended moderation sellers '.$this->sellerUsers()->where('banned', 1)->count(),
            ],
            'commission' => [
                'Active commission mode '.$mode,
                'Configured categories '.$this->configuredCategories(),
                'Configured sellers '.DB::table('shops')->where('commission_percentage', '>', 0)->count(),
                'Product-wise commission products '.DB::table('products')->where('admin_commission_rate', '>', 0)->count(),
            ],
            'fulfillment' => [
                'Courier assigned orders '.$this->assignedOrders(true),
                'Unassigned courier orders '.$this->assignedOrders(false),
                'Delivered fulfillment orders '.$this->orders('delivered'),
                'Pending fulfillment orders '.$this->orders('pending'),
            ],
            'payouts' => $this->payoutLines(),
            'refunds' => $this->refundLines(),
            'cod' => $this->codLines(),
        ];
    }

    public function search(array $filters): array
    {
        $section = $filters['section'] !== '' ? $filters['section'] : 'orders';
        $query = trim($filters['q']);
        $status = $filters['status'];

        return match ($section) {
            'sellers' => $this->sellerRows($query, $status),
            'products' => $this->productRows($query, $status),
            'payments' => $this->paymentRows($query, $status),
            default => $this->orderRows($query, $status),
        };
    }

    private function sellerUsers()
    {
        return DB::table('users')->where('user_type', 'seller');
    }

    private function activeSellers(): int
    {
        return DB::table('users')
            ->join('shops', 'shops.user_id', '=', 'users.id')
            ->where('users.user_type', 'seller')
            ->where('users.banned', 0)
            ->where('shops.verification_status', 1)
            ->distinct()
            ->count('users.id');
    }

    private function pendingShops(): int
    {
        return DB::table('shops')
            ->join('users', 'users.id', '=', 'shops.user_id')
            ->where('users.user_type', 'seller')
            ->where('users.banned', 0)
            ->where('shops.verification_status', 0)
            ->where(function ($query) {
                $query->whereNull('shops.profile_rejection_reason')->orWhere('shops.profile_rejection_reason', '');
            })
            ->count();
    }

    private function pendingProducts(): int
    {
        return DB::table('products')
            ->where('approved', 0)
            ->where(function ($query) {
                $query->whereNull('catalog_rejection_reason')->orWhere('catalog_rejection_reason', '');
            })
            ->count();
    }

    private function rejectedProducts(): int
    {
        return DB::table('products')
            ->where('approved', 0)
            ->whereNotNull('catalog_rejection_reason')
            ->where('catalog_rejection_reason', '!=', '')
            ->count();
    }

    private function orders(string $status): int
    {
        return DB::table('orders')->where('delivery_status', $status)->count();
    }

    private function assignedOrders(bool $assigned): int
    {
        $query = DB::table('orders');
        if ($assigned) {
            return $query->whereNotNull('assign_delivery_boy')->where('assign_delivery_boy', '!=', 0)->count();
        }

        return $query->where(function ($inner) {
            $inner->whereNull('assign_delivery_boy')->orWhere('assign_delivery_boy', 0);
        })->count();
    }

    private function configuredCategories(): int
    {
        return DB::table('categories')->where(function ($query) {
            $query->where('commision_rate', '>', 0)->orWhere('seller_commission_rate', '>', 0);
        })->count();
    }

    private function payoutLines(): array
    {
        return [
            'Open seller payout requests '.$this->payoutStatusCount('seller_payout_requests', ['pending', 'approved']),
            'Paid seller payout requests '.$this->payoutStatusCount('seller_payout_requests', ['paid']),
            'Open courier payout requests '.$this->payoutStatusCount('courier_payout_requests', ['pending', 'approved']),
            'Paid courier payout requests '.$this->payoutStatusCount('courier_payout_requests', ['paid']),
        ];
    }

    private function refundLines(): array
    {
        if (!Schema::hasTable('customer_refund_requests')) {
            return [
                'Pending refund requests 0',
                'Approved refund requests 0',
                'Processed refund requests 0',
                'Rejected refund requests 0',
            ];
        }

        return [
            'Pending refund requests '.$this->statusCount('customer_refund_requests', 'pending'),
            'Approved refund requests '.$this->statusCount('customer_refund_requests', 'approved'),
            'Processed refund requests '.$this->statusCount('customer_refund_requests', 'processed'),
            'Rejected refund requests '.$this->statusCount('customer_refund_requests', 'rejected'),
        ];
    }

    private function codLines(): array
    {
        if (!Schema::hasTable('courier_cod_collections')) {
            return [
                'Open COD collections 0',
                'Remitted COD collections 0',
                'Unpaid COD orders 0',
            ];
        }

        $open = $this->openCodCollections();
        $remitted = $this->remittedCodCollections();
        $unpaidCodOrders = DB::table('orders')
            ->where('payment_type', 'cash_on_delivery')
            ->where('payment_status', 'unpaid')
            ->count();

        return [
            'Open COD collections '.$open,
            'Remitted COD collections '.$remitted,
            'Unpaid COD orders '.$unpaidCodOrders,
        ];
    }

    private function payoutStatusCount(string $table, array $statuses): int
    {
        if (!Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->whereIn('status', $statuses)->count();
    }

    private function statusCount(string $table, string $status): int
    {
        if (!Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->where('status', $status)->count();
    }

    private function openCodCollections(): int
    {
        if (!Schema::hasTable('courier_cod_collections')) {
            return 0;
        }

        if (!Schema::hasTable('courier_cod_remittances')) {
            return DB::table('courier_cod_collections')->count();
        }

        return DB::table('courier_cod_collections')
            ->whereNotIn('id', DB::table('courier_cod_remittances')->select('collection_id'))
            ->count();
    }

    private function remittedCodCollections(): int
    {
        if (!Schema::hasTable('courier_cod_remittances')) {
            return 0;
        }

        return DB::table('courier_cod_remittances')->distinct()->count('collection_id');
    }

    private function paymentCounts(): array
    {
        $counts = ['total' => 0, 'pending' => 0, 'paid' => 0, 'failed' => 0, 'cancelled' => 0];
        if (!Schema::hasTable('payment_intents')) {
            return $counts;
        }
        $counts['total'] = DB::table('payment_intents')->count();
        foreach (['pending', 'paid', 'failed', 'cancelled'] as $status) {
            $counts[$status] = DB::table('payment_intents')->where('status', $status)->count();
        }

        return $counts;
    }

    private function sellerRows(string $query, string $status): array
    {
        return DB::table('shops')
            ->join('users', 'users.id', '=', 'shops.user_id')
            ->where('users.user_type', 'seller')
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($inner) use ($query) {
                    $inner->where('shops.name', 'like', '%'.$query.'%')
                        ->orWhere('users.email', 'like', '%'.$query.'%')
                        ->orWhere('users.name', 'like', '%'.$query.'%');
                });
            })
            ->when($status === 'suspended', fn ($builder) => $builder->where('users.banned', 1))
            ->when(in_array($status, ['approved', 'active', 'pending', 'rejected'], true), function ($builder) use ($status) {
                $approved = in_array($status, ['approved', 'active'], true);
                $builder->where('users.banned', 0)->where('shops.verification_status', $approved ? 1 : 0);

                if ($status === 'pending') {
                    $builder->whereRaw("TRIM(COALESCE(shops.profile_rejection_reason, '')) = ''");
                } elseif ($status === 'rejected') {
                    $builder->whereRaw("TRIM(COALESCE(shops.profile_rejection_reason, '')) <> ''");
                }
            })
            ->orderByDesc('shops.id')
            ->limit(15)
            ->get(['shops.name', 'shops.verification_status', 'shops.profile_rejection_reason', 'users.banned'])
            ->map(fn ($row) => 'Report seller '.$row->name.' '.$this->sellerState($row))
            ->all();
    }

    private function sellerState(object $row): string
    {
        if ((int) $row->banned === 1) {
            return 'suspended';
        }
        if ((int) $row->verification_status === 1) {
            return 'approved';
        }

        return filled($row->profile_rejection_reason ?? null) ? 'rejected' : 'pending';
    }

    private function productRows(string $query, string $status): array
    {
        return DB::table('products')
            ->when($query !== '', fn ($builder) => $builder->where('name', 'like', '%'.$query.'%'))
            ->when($status === 'approved', fn ($builder) => $builder->where('approved', 1))
            ->when($status === 'published', fn ($builder) => $builder->where('published', 1))
            ->when($status === 'pending', function ($builder) {
                $builder->where('approved', 0)->where(function ($inner) {
                    $inner->whereNull('catalog_rejection_reason')->orWhere('catalog_rejection_reason', '');
                });
            })
            ->when($status === 'rejected', function ($builder) {
                $builder->where('approved', 0)->whereNotNull('catalog_rejection_reason')->where('catalog_rejection_reason', '!=', '');
            })
            ->orderByDesc('id')
            ->limit(15)
            ->get(['name', 'approved', 'published', 'catalog_rejection_reason'])
            ->map(function ($row) {
                $state = (int) $row->approved === 1 ? 'approved' : (filled($row->catalog_rejection_reason ?? null) ? 'rejected' : 'pending');
                return 'Report product '.$row->name.' '.$state;
            })
            ->all();
    }

    private function orderRows(string $query, string $status): array
    {
        return DB::table('orders')
            ->when($query !== '', fn ($builder) => $builder->where('code', 'like', '%'.$query.'%'))
            ->when($status !== '', fn ($builder) => $builder->where('delivery_status', $status))
            ->orderByDesc('id')
            ->limit(15)
            ->get(['code', 'delivery_status'])
            ->map(fn ($row) => 'Report order '.$row->code.' '.$row->delivery_status)
            ->all();
    }

    private function paymentRows(string $query, string $status): array
    {
        if (!Schema::hasTable('payment_intents')) {
            return [];
        }

        return DB::table('payment_intents')
            ->leftJoin('orders', 'orders.id', '=', 'payment_intents.order_id')
            ->when($query !== '', fn ($builder) => $builder->where('orders.code', 'like', '%'.$query.'%'))
            ->when($status !== '', fn ($builder) => $builder->where('payment_intents.status', $status))
            ->orderByDesc('payment_intents.id')
            ->limit(15)
            ->get(['orders.code', 'payment_intents.status', 'payment_intents.id'])
            ->map(fn ($row) => 'Report payment '.($row->code ?: 'intent '.$row->id).' '.$row->status)
            ->all();
    }
}
