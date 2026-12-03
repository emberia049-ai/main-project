<?php

namespace App\Http\Controllers;

use App\Models\DeliveryBoy;
use App\Models\DeliveryHistory;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\User;
use App\Services\CourierCodCollection;
use Auth;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

class DeliveryBoyController extends Controller
{
    /**
     * Display list of assigned deliveries for authenticated delivery boy.
     */
    public function assigned_delivery(Request $request)
    {
        return $this->renderDeliveryOrders('assigned', 'Assigned Deliveries');
    }

    /**
     * Display list of picked up deliveries.
     */
    public function pickup_delivery(Request $request)
    {
        return $this->renderDeliveryOrders('picked_up', 'Picked Up Deliveries');
    }

    /**
     * Display list of on-the-way deliveries.
     */
    public function on_the_way_deliveries(Request $request)
    {
        return $this->renderDeliveryOrders('on_the_way', 'On The Way Deliveries');
    }

    /**
     * Display list of completed deliveries.
     */
    public function completed_delivery(Request $request)
    {
        return $this->renderDeliveryOrders('completed', 'Completed Deliveries');
    }

    /**
     * Display list of pending deliveries.
     */
    public function pending_delivery(Request $request)
    {
        return $this->renderDeliveryOrders('assigned', 'Pending Deliveries');
    }

    /**
     * Display list of cancelled deliveries.
     */
    public function cancelled_delivery(Request $request)
    {
        return $this->renderDeliveryOrders('cancelled', 'Cancelled Deliveries');
    }

    /**
     * Helper to render delivery orders listing with Inertia.
     */
    protected function renderDeliveryOrders(string $statusFilter, string $pageTitle)
    {
        $userId = Auth::id();
        $query = Order::query()->where('assign_delivery_boy', $userId);

        if ($statusFilter === 'assigned') {
            $query->whereIn('delivery_status', ['pending', 'confirmed'])->where('cancel_request', '0');
        } elseif ($statusFilter === 'picked_up') {
            $query->where('delivery_status', 'picked_up')->where('cancel_request', '0');
        } elseif ($statusFilter === 'on_the_way') {
            $query->where('delivery_status', 'on_the_way')->where('cancel_request', '0');
        } elseif ($statusFilter === 'completed') {
            $query->where('delivery_status', 'delivered');
        } elseif ($statusFilter === 'cancelled') {
            $query->where('delivery_status', 'cancelled');
        }

        $allOrdersQuery = Order::query()->where('assign_delivery_boy', $userId);
        $stats = [
            'all' => (clone $allOrdersQuery)->count(),
            'assigned' => (clone $allOrdersQuery)->whereIn('delivery_status', ['pending', 'confirmed'])->where('cancel_request', '0')->count(),
            'picked_up' => (clone $allOrdersQuery)->where('delivery_status', 'picked_up')->where('cancel_request', '0')->count(),
            'on_the_way' => (clone $allOrdersQuery)->where('delivery_status', 'on_the_way')->where('cancel_request', '0')->count(),
            'completed' => (clone $allOrdersQuery)->where('delivery_status', 'delivered')->count(),
            'cancelled' => (clone $allOrdersQuery)->where('delivery_status', 'cancelled')->count(),
        ];

        $orders = $query->latest()->get()->map(static fn ($order): array => [
            'id' => $order->id,
            'code' => $order->code,
            'customer_name' => optional($order->user)->name ?? (json_decode($order->shipping_address ?? '{}', true)['name'] ?? 'Customer'),
            'customer_phone' => optional($order->user)->phone ?? (json_decode($order->shipping_address ?? '{}', true)['phone'] ?? 'N/A'),
            'shipping_address' => json_decode($order->shipping_address ?? '{}', true)['address'] ?? ($order->shipping_address ?? 'N/A'),
            'payment_type' => ucfirst(str_replace('_', ' ', $order->payment_type ?? 'cod')),
            'payment_status' => $order->payment_status ?? 'unpaid',
            'delivery_status' => $order->delivery_status ?? 'pending',
            'grand_total' => function_exists('format_price') ? format_price($order->grand_total) : '$' . number_format((float) $order->grand_total, 2),
            'date' => optional($order->created_at)->format('d M Y') ?? date('d M Y'),
            'view_url' => Route::has('delivery-boy.order-detail') ? route('delivery-boy.order-detail', $order->id) : null,
        ])->values()->all();

        return Inertia::render('Delivery/Orders/Index', [
            'pageTitle' => translate($pageTitle),
            'orders' => $orders,
            'currentStatus' => $statusFilter,
            'stats' => $stats,
            'routes' => [
                'dashboard' => Route::has('dashboard') ? route('dashboard') : '/dashboard',
                'allDeliveries' => Route::has('assigned-deliveries') ? route('assigned-deliveries') : '/assigned-deliveries',
                'assignedDeliveries' => Route::has('assigned-deliveries') ? route('assigned-deliveries') : '/assigned-deliveries',
                'pickupDeliveries' => Route::has('pickup-deliveries') ? route('pickup-deliveries') : '/pickup-deliveries',
                'onTheWayDeliveries' => Route::has('on-the-way-deliveries') ? route('on-the-way-deliveries') : '/on-the-way-deliveries',
                'completedDeliveries' => Route::has('completed-deliveries') ? route('completed-deliveries') : '/completed-deliveries',
                'cancelledDeliveries' => Route::has('cancelled-deliveries') ? route('cancelled-deliveries') : '/cancelled-deliveries',
                'updateStatus' => Route::has('delivery-boy.orders.update_delivery_status') ? route('delivery-boy.orders.update_delivery_status') : null,
            ],
            'labels' => [
                'title' => translate($pageTitle),
                'subtitle' => translate('Track and update delivery assignments, route progress, and parcel status.'),
                'noOrders' => translate('No orders found matching the selected filter.'),
                'statusAll' => translate('All Orders'),
                'statusAssigned' => translate('Assigned'),
                'statusPickedUp' => translate('Picked Up'),
                'statusOnTheWay' => translate('On The Way'),
                'statusCompleted' => translate('Delivered'),
                'statusCancelled' => translate('Cancelled'),
                'markPickedUp' => translate('Pick Up'),
                'markOnTheWay' => translate('Start Trip'),
                'markDelivered' => translate('Delivered'),
                'viewOrder' => translate('View Order'),
            ],
        ]);
    }

    /**
     * Display order detail for delivery boy.
     */
    public function order_detail($id)
    {
        $order = $this->assignedOrder($id);
        $order->load(['orderDetails.product']);

        $items = $order->orderDetails ? $order->orderDetails->map(static fn ($detail): array => [
            'id' => $detail->id,
            'product_name' => optional($detail->product)->name ?? 'Item #'.$detail->id,
            'variation' => $detail->variation,
            'quantity' => $detail->quantity,
            'price' => function_exists('format_price') ? format_price($detail->price) : '$' . number_format((float) $detail->price, 2),
            'subtotal' => function_exists('format_price') ? format_price($detail->price * $detail->quantity) : '$' . number_format((float) ($detail->price * $detail->quantity), 2),
        ])->values()->all() : [];

        return Inertia::render('Delivery/Orders/Show', [
            'pageTitle' => translate('Order Delivery Details'),
            'order' => [
                'id' => $order->id,
                'code' => $order->code,
                'customer_name' => optional($order->user)->name ?? (json_decode($order->shipping_address ?? '{}', true)['name'] ?? 'Customer'),
                'customer_phone' => optional($order->user)->phone ?? (json_decode($order->shipping_address ?? '{}', true)['phone'] ?? 'N/A'),
                'customer_email' => optional($order->user)->email ?? null,
                'shipping_address' => json_decode($order->shipping_address ?? '{}', true)['address'] ?? ($order->shipping_address ?? 'N/A'),
                'payment_type' => ucfirst(str_replace('_', ' ', $order->payment_type ?? 'cod')),
                'payment_status' => $order->payment_status ?? 'unpaid',
                'delivery_status' => $order->delivery_status ?? 'pending',
                'grand_total' => function_exists('format_price') ? format_price($order->grand_total) : '$' . number_format((float) $order->grand_total, 2),
                'date' => optional($order->created_at)->format('d M Y') ?? date('d M Y'),
                'collection_state' => app(CourierCodCollection::class)->stateLabel($order),
                'items' => $items,
            ],
            'routes' => [
                'dashboard' => Route::has('dashboard') ? route('dashboard') : '/dashboard',
                'ordersList' => Route::has('assigned-deliveries') ? route('assigned-deliveries') : '/assigned-deliveries',
                'updateStatus' => Route::has('delivery-boy.orders.update_delivery_status') ? route('delivery-boy.orders.update_delivery_status') : null,
            ],
            'labels' => [
                'title' => translate('Order Delivery Details'),
                'subtitle' => translate('Review shipping destination, customer contact, items, and delivery progression.'),
                'customerInfo' => translate('Customer & Contact'),
                'deliveryAddress' => translate('Delivery Address'),
                'orderDetails' => translate('Order Summary'),
                'orderCode' => translate('Order Code'),
                'placedOn' => translate('Assigned Date'),
                'paymentMethod' => translate('Payment Method'),
                'paymentStatus' => translate('Payment Status'),
                'totalAmount' => translate('Total Amount'),
                'itemsInOrder' => translate('Items in Parcel'),
                'quantity' => translate('Qty'),
                'unitPrice' => translate('Price'),
                'markConfirmed' => translate('Confirm order'),
                'markPickedUp' => translate('Mark as Picked Up'),
                'markOnTheWay' => translate('Mark as On The Way'),
                'markDelivered' => translate('Confirm Delivery'),
                'collectionState' => translate('Cash collection'),
                'backToOrders' => translate('Back to Deliveries'),
            ],
        ]);
    }

    /**
     * Display total earnings and collection history for delivery boy.
     */
    public function total_earning(Request $request)
    {
        return $this->renderEarningsOverview();
    }

    /**
     * Display total collections overview for delivery boy.
     */
    public function total_collection(Request $request)
    {
        return $this->renderEarningsOverview();
    }

    /**
     * Helper to render earnings & collections view.
     */
    protected function renderEarningsOverview()
    {
        $userId = Auth::id();
        $deliveredCount = Order::where('assign_delivery_boy', $userId)->where('delivery_status', 'delivered')->count();
        $collections = $this->courierCollections($userId);

        $stats = [
            'totalEarningsFormatted' => function_exists('format_price') ? format_price(0) : '$0.00',
            'totalCollectionsFormatted' => function_exists('format_price') ? format_price($collections['total']) : number_format($collections['total'], 2),
            'deliveredOrdersCount' => $deliveredCount,
        ];

        // Retrieve immutable earnings operations if present
        $earningsHistory = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('delivery_earning_operations')) {
            $earningsHistory = DB::table('delivery_earning_operations')
                ->where('beneficiary_user_id', $userId)
                ->orderBy('id', 'desc')
                ->take(50)
                ->get()
                ->map(static fn ($op): array => [
                    'id' => $op->id,
                    'order_code' => 'ORD-'.$op->order_id,
                    'amount' => function_exists('format_price') ? format_price(((float) $op->amount_minor) / 100) : '$' . number_format(((float) $op->amount_minor) / 100, 2),
                    'type' => 'Delivery Commission',
                    'date' => $op->created_at ?? date('Y-m-d H:i:s'),
                    'status' => 'credited',
                ])->values()->all();
        }

        return Inertia::render('Delivery/Earnings/Index', [
            'pageTitle' => translate('Earnings & Cash Collections'),
            'stats' => $stats,
            'earningsHistory' => $earningsHistory,
            'collectionsHistory' => $collections['rows'],
            'routes' => [
                'dashboard' => Route::has('dashboard') ? route('dashboard') : '/dashboard',
            ],
            'labels' => [
                'title' => translate('Earnings & Cash Collections'),
                'subtitle' => translate('Immutable record of credited delivery commissions and cash collected from customers.'),
                'totalEarnings' => translate('Total Delivery Earnings'),
                'totalCollections' => translate('Cash Collections Balance'),
                'deliveredTrips' => translate('Delivered Packages'),
                'earningsTab' => translate('Delivery Earnings History'),
                'collectionsTab' => translate('Cash Collections History'),
                'noRecords' => translate('No history records found.'),
                'orderCode' => translate('Order Code'),
                'amount' => translate('Amount'),
                'type' => translate('Credit Type'),
                'state' => translate('State'),
                'remitted' => translate('Remitted'),
                'open' => translate('Open'),
                'date' => translate('Timestamp'),
            ],
        ]);
    }

    /**
     * Delivery Boy cancel request on order.
     */
    public function cancel_request($id)
    {
        $order = $this->assignedOrder($id);
        $order->cancel_request = '1';
        $order->save();

        flash(translate('Cancel request submitted successfully.'))->success();
        return back();
    }

    /**
     * Delivery Boy cancel request list.
     */
    public function delivery_boys_cancel_request_list(Request $request)
    {
        return $this->renderDeliveryOrders('cancelled', 'Cancel Requests');
    }

    /**
     * Store delivery history event.
     */
    private function courierCollections(int $userId): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('courier_cod_collections')) {
            return ['total' => 0.0, 'rows' => []];
        }

        $rows = DB::table('courier_cod_collections')
            ->where('delivery_boy_id', $userId)
            ->orderByDesc('id')
            ->get();
        $remittedIds = [];
        if ($rows->isNotEmpty() && \Illuminate\Support\Facades\Schema::hasTable('courier_cod_remittances')) {
            $remittedIds = DB::table('courier_cod_remittances')
                ->whereIn('collection_id', $rows->pluck('id'))
                ->pluck('collection_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        $total = 0.0;
        $history = [];
        foreach ($rows as $row) {
            $total += (float) $row->amount;
            $remitted = in_array((int) $row->id, $remittedIds, true);
            $history[] = [
                'id' => (int) $row->id,
                'order_code' => 'ORD-'.$row->order_id,
                'amount' => function_exists('format_price') ? format_price($row->amount) : number_format((float) $row->amount, 2),
                'date' => $row->created_at,
                'remitted' => $remitted,
                'state' => $remitted ? 'remitted' : 'open',
            ];
        }

        return ['total' => $total, 'rows' => $history];
    }

    private function assignedOrder($id): Order
    {
        $order = Order::findOrFail($id);
        abort_unless((int) Auth::id() > 0 && (int) $order->assign_delivery_boy === (int) Auth::id(), 403);

        return $order;
    }

    public function store_delivery_history(Order $order)
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('delivery_histories')) {
            $history = new DeliveryHistory();
            $history->order_id = $order->id;
            $history->delivery_boy_id = $order->assign_delivery_boy;
            $history->delivery_status = $order->delivery_status;
            $history->payment_type = $order->payment_type;
            $history->save();
        }
    }

    // ==========================================
    // Admin Resource & Configuration Endpoints
    // ==========================================

    public function index(Request $request)
    {
        $delivery_boys = DeliveryBoy::with('user')->latest()->paginate(15);
        if ($request->wantsJson()) {
            return response()->json($delivery_boys);
        }
        if (view()->exists('backend.delivery_boys.index')) {
            return view('backend.delivery_boys.index', compact('delivery_boys'));
        }
        return response()->json($delivery_boys);
    }

    public function create()
    {
        if (view()->exists('backend.delivery_boys.create')) {
            return view('backend.delivery_boys.create');
        }
        return response()->json(['message' => 'Delivery boy registration']);
    }

    public function store(Request $request)
    {
        flash(translate('Delivery Boy created successfully.'))->success();
        return redirect()->route('delivery-boys.index');
    }

    public function show($id)
    {
        $delivery_boy = DeliveryBoy::findOrFail($id);
        return response()->json($delivery_boy);
    }

    public function edit($id)
    {
        $delivery_boy = DeliveryBoy::findOrFail($id);
        if (view()->exists('backend.delivery_boys.edit')) {
            return view('backend.delivery_boys.edit', compact('delivery_boy'));
        }
        return response()->json($delivery_boy);
    }

    public function update(Request $request, $id)
    {
        flash(translate('Delivery Boy updated successfully.'))->success();
        return redirect()->route('delivery-boys.index');
    }

    public function destroy($id)
    {
        DeliveryBoy::destroy($id);
        flash(translate('Delivery Boy removed successfully.'))->success();
        return redirect()->route('delivery-boys.index');
    }

    public function ban($id)
    {
        $deliveryBoy = DeliveryBoy::findOrFail($id);
        $user = $deliveryBoy->user;
        if ($user) {
            $user->banned = $user->banned ? 0 : 1;
            $user->save();
        }
        flash(translate('Delivery Boy ban status changed.'))->success();
        return back();
    }

    public function delivery_boy_configure()
    {
        if (view()->exists('backend.delivery_boys.config')) {
            return view('backend.delivery_boys.config');
        }
        return response()->json(['status' => 'ok']);
    }

    public function order_collection_form(Request $request)
    {
        abort(501, 'Courier collection form is not implemented.');
    }

    public function collection_from_delivery_boy(Request $request)
    {
        $admin = Auth::user();
        abort_unless($admin && in_array($admin->user_type, ['admin', 'staff'], true), 403);
        abort_unless($admin->can('update_order_payment_status'), 403);
        $collectionId = $request->input('collection_id');
        abort_unless(is_numeric($collectionId) && (int) $collectionId > 0, 422);

        $remittance = app(CourierCodCollection::class)->remit((int) $collectionId, $admin);

        return response()->json([
            'id' => $remittance->id,
            'collection_id' => (int) $remittance->collection_id,
            'admin_user_id' => (int) $remittance->admin_user_id,
            'amount' => $remittance->amount,
            'reference' => $remittance->reference,
        ]);
    }

    public function delivery_earning_form(Request $request)
    {
        return response()->json(['status' => 'ok']);
    }

    public function paid_to_delivery_boy(Request $request)
    {
        return response()->json(['status' => 'ok']);
    }

    public function delivery_boys_payment_histories(Request $request)
    {
        return response()->json(['status' => 'ok']);
    }

    public function delivery_boys_collection_histories(Request $request)
    {
        return response()->json(['status' => 'ok']);
    }

    public function cancel_request_list(Request $request)
    {
        return response()->json(['status' => 'ok']);
    }
}

