<?php

namespace App\Http\Controllers\Seller;
use Illuminate\Http\Request;
use DB;
use Inertia\Inertia;
class NotificationController extends Controller
{
    public function index() {
        $notifications = auth()->user()->notifications()->paginate(15);
        auth()->user()->unreadNotifications->markAsRead();
        $showDesign = get_setting('notification_show_type') !== 'only_text';
        return Inertia::render('Seller/Notifications/Index', [
            'pageTitle' => translate('Notifications'),
            'showDesign' => $showDesign,
            'notifications' => $notifications->through(fn ($notification): array => $this->serializeNotification($notification)),
            'pagination' => [
                'links' => $notifications->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'], 'active' => (bool) $link['active'],
                ])->values(),
            ],
            'routes' => ['bulkDelete' => route('seller.notifications.bulk_delete')],
            'labels' => array_map(static fn ($v): string => translate($v), ['selectAll' => 'Select All', 'deleteSelection' => 'Delete Selection', 'deleted' => 'Notification Deleted successfully', 'failed' => 'Something went wrong', 'empty' => 'No notification found', 'pagination' => 'Notification pages']),
        ]);
    }

    public function bulkDelete(Request $request){
        if($request->notification_ids){
            foreach($request->notification_ids as $notificationId){
                DB::table('notifications')->where('id',$notificationId)->delete();
            }
        }
        return 1;
    }

    public function drawerNotifications(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json(['unreadCount' => 0, 'notifications' => []]);
        }

        $unreadCount = $user->unreadNotifications()->count();
        $notifications = $user->notifications()->latest()->take(10)->get()->map(function ($notification) {
            $serialized = $this->serializeNotification($notification);
            return [
                'id' => $notification->id,
                'content' => strip_tags($serialized['contentHtml']),
                'contentHtml' => $serialized['contentHtml'],
                'read' => $notification->read_at !== null,
                'createdAt' => $serialized['createdAt'],
                'image' => $serialized['image'],
            ];
        })->values()->all();

        return response()->json([
            'unreadCount' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $user = auth()->user();
        if ($user) {
            $user->unreadNotifications->markAsRead();
        }
        return response()->json([
            'success' => true,
            'unreadCount' => 0,
        ]);
    }

    public function readAndRedirect($id) {
        $decorator = "App\Http\Controllers\NotificationController";
        return (new $decorator)->readAndRedirect($id);
    }

    private function serializeNotification($notification): array
    {
        $type = get_notification_type($notification->notification_type_id, 'id');
        $content = $type?->getTranslation('default_text') ?? '';
        $data = is_array($notification->data) ? $notification->data : [];
        if ($notification->type === 'App\Notifications\OrderNotification' && isset($data['order_code'])) {
            $route = route('seller.orders.show', encrypt($data['order_code']));
            $content = str_replace('[[order_code]]', '<a href="'.e($route).'">'.e($data['order_code']).'</a>', $content);
        } elseif ($notification->type === 'App\Notifications\ShopProductNotification' && isset($data['id'], $data['type'], $data['name'])) {
            $route = $data['type'] === 'physical'
                ? route('seller.products.edit', ['id' => $data['id'], 'lang' => env('DEFAULT_LANGUAGE')])
                : route('seller.digitalproducts.edit', ['id' => $data['id'], 'lang' => env('DEFAULT_LANGUAGE')]);
            $content = str_replace('[[product_name]]', '<a href="'.e($route).'">'.e($data['name']).'</a>', $content);
        } elseif ($notification->type === 'App\Notifications\PayoutNotification' && isset($data['status'], $data['name'], $data['payment_amount'])) {
            $route = $data['status'] === 'pending' ? route('seller.money_withdraw_requests.index') : route('seller.payments.index');
            $content = str_replace('[[shop_name]]', '<a href="'.e($route).'">'.e($data['name']).'</a>', $content);
            $content = str_replace('[[amount]]', e(single_price($data['payment_amount'])), $content);
        }
        return [
            'id' => $notification->id,
            'contentHtml' => $content,
            'createdAt' => optional($notification->created_at)->format('F j Y, g:i a'),
            'image' => $type?->image ? uploaded_asset($type->image) : static_asset('assets/img/notification.png'),
        ];
    }
}
