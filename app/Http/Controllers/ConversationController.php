<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Conversation;
use App\Models\BusinessSetting;
use App\Models\Message;
use App\Models\Product;
use Auth;
use Mail;
use Inertia\Inertia;
use App\Mail\ConversationMailManager;

class ConversationController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_product_conversations'])->only('admin_index');
        $this->middleware(['permission:delete_product_conversations'])->only('destroy');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (BusinessSetting::where('type', 'conversation_system')->first()->value == 1) {
            $conversations = Conversation::where('sender_id', Auth::user()->id)->orWhere('receiver_id', Auth::user()->id)->orderBy('updated_at', 'desc')->paginate(8);

            $userId = Auth::user()->id;
            $items = collect($conversations->items())->map(function ($conversation) use ($userId) {
                if (! $conversation->receiver || ! $conversation->sender) {
                    return null;
                }
                $other = $conversation->sender_id == $userId ? $conversation->receiver : $conversation->sender;
                $shop = $other->shop;
                $lastMessage = $conversation->messages->last();
                $isNew = ($conversation->sender_id == $userId && $conversation->sender_viewed == 0)
                    || ($conversation->receiver_id == $userId && $conversation->receiver_viewed == 0);
                return [
                    'id' => $conversation->id,
                    'title' => $conversation->title,
                    'isNew' => (bool) $isNew,
                    'lastMessage' => $lastMessage?->message,
                    'lastMessageAt' => $lastMessage ? date('d.m.Y h:i:m', strtotime($lastMessage->created_at)) : null,
                    'otherName' => $shop ? $shop->name : $other->name,
                    'shopSlug' => $shop?->slug,
                    'avatar' => $shop ? uploaded_asset($shop->logo) : ($other->avatar_original ? uploaded_asset($other->avatar_original) : static_asset('assets/img/avatar-place.png')),
                    'showUrl' => route('conversations.show', encrypt($conversation->id)),
                ];
            })->filter()->values()->all();

            $links = [];
            if ($conversations->hasPages()) {
                foreach ($conversations->getUrlRange(1, $conversations->lastPage()) as $page => $url) {
                    $links[] = ['label' => (string) $page, 'url' => $url, 'active' => $page === $conversations->currentPage()];
                }
            }

            return Inertia::render('Customer/Conversations/Index', [
                'pageTitle' => translate('Conversations'),
                'conversations' => $items,
                'pagination' => ['links' => $links],
                'labels' => [
                    'hint' => translate('Select a conversation to view all messages'),
                    'new' => translate('New'),
                    'empty' => translate("There isn't anything added yet"),
                    'pagination' => translate('Pagination'),
                ],
            ]);
        } else {
            flash(translate('Conversation is disabled at this moment'))->warning();
            return back();
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function admin_index()
    {
        if (BusinessSetting::where('type', 'conversation_system')->first()->value == 1) {
            $conversations = Conversation::orderBy('updated_at', 'desc')->get();
            return view('backend.support.conversations.index', compact('conversations'));
        } else {
            flash(translate('Conversation is disabled at this moment'))->warning();
            return back();
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $user_type = Product::findOrFail($request->product_id)->user->user_type;

        $conversation = new Conversation;
        $conversation->sender_id = Auth::user()->id;
        $conversation->receiver_id = Product::findOrFail($request->product_id)->user->id;
        $conversation->title = $request->title;

        if ($conversation->save()) {
            $message = new Message;
            $message->conversation_id = $conversation->id;
            $message->user_id = Auth::user()->id;
            $message->message = $request->message;

            if ($message->save()) {
                $this->send_message_to_seller($conversation, $message, $user_type);
            }
        }

        flash(translate('Message has been sent to seller'))->success();
        return back();
    }

    public function send_message_to_seller($conversation, $message, $user_type)
    {
        $array['view'] = 'emails.conversation';
        $array['subject'] = translate('Sender').':- '. Auth::user()->name;
        $array['from'] = env('MAIL_FROM_ADDRESS');
        $array['content'] = translate('Hi! You recieved a message from ') . Auth::user()->name . '.';
        $array['sender'] = Auth::user()->name;

        if ($user_type == 'admin') {
            $array['link'] = route('conversations.admin_show', encrypt($conversation->id));
        } else {
            $array['link'] = route('conversations.show', encrypt($conversation->id));
        }

        $array['details'] = $message->message;

        try {
            Mail::to($conversation->receiver->email)->queue(new ConversationMailManager($array));
        } catch (\Exception $e) {
            //dd($e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $conversation = Conversation::findOrFail(decrypt($id));
        if ($conversation->sender_id == Auth::user()->id) {
            $conversation->sender_viewed = 1;
        } elseif ($conversation->receiver_id == Auth::user()->id) {
            $conversation->receiver_viewed = 1;
        }
        $conversation->save();
        return Inertia::render('Customer/Conversations/Show', [
            'pageTitle' => translate('Conversations With ') . $this->otherPartyName($conversation),
            'conversation' => $this->conversationPayload($conversation),
            'routes' => [
                'store' => route('messages.store'),
                'refresh' => route('conversations.refresh'),
            ],
            'labels' => [
                'with' => translate('Conversations With '),
                'betweenYouAnd' => translate('Between you and'),
                'typeReply' => translate('Type your reply'),
                'send' => translate('Send'),
            ],
        ]);
    }

    private function otherPartyName(Conversation $conversation): string
    {
        $userId = Auth::user()->id;
        $other = $conversation->sender_id == $userId ? $conversation->receiver : $conversation->sender;
        return $other ? ($other->shop ? $other->shop->name : $other->name) : '';
    }

    private function conversationPayload(Conversation $conversation): array
    {
        $userId = Auth::user()->id;
        $other = $conversation->sender_id == $userId ? $conversation->receiver : $conversation->sender;
        $messages = $conversation->messages->map(function ($message) use ($userId) {
            $user = $message->user;
            $shop = $user?->shop;
            return [
                'id' => $message->id,
                'message' => $message->message,
                'mine' => $message->user_id == $userId,
                'createdAt' => date('h:i:m d-m-Y', strtotime($message->created_at)),
                'avatar' => ($userId != $message->user_id && $shop)
                    ? uploaded_asset($shop->logo)
                    : ($user?->avatar_original ? uploaded_asset($user->avatar_original) : static_asset('assets/img/avatar-place.png')),
                'shopSlug' => $shop?->slug,
            ];
        })->values()->all();

        return [
            'id' => $conversation->id,
            'encryptedId' => encrypt($conversation->id),
            'title' => $conversation->title,
            'otherName' => $other ? ($other->shop ? $other->shop->name : $other->name) : '',
            'otherShopSlug' => $other?->shop?->slug,
            'messages' => $messages,
        ];
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function refresh(Request $request)
    {
        $conversation = Conversation::findOrFail(decrypt($request->id));
        if ($conversation->sender_id == Auth::user()->id) {
            $conversation->sender_viewed = 1;
            $conversation->save();
        } else {
            $conversation->receiver_viewed = 1;
            $conversation->save();
        }
        if ($request->wantsJson() || $request->ajax()) {
            $userId = Auth::user()->id;
            $messages = $conversation->messages->map(function ($message) use ($userId) {
                $user = $message->user;
                $shop = $user?->shop;
                return [
                    'id' => $message->id,
                    'message' => $message->message,
                    'mine' => $message->user_id == $userId,
                    'createdAt' => date('h:i:m d-m-Y', strtotime($message->created_at)),
                    'avatar' => ($userId != $message->user_id && $shop)
                        ? (function_exists('uploaded_asset') ? uploaded_asset($shop->logo) : null)
                        : ($user?->avatar_original && function_exists('uploaded_asset') ? uploaded_asset($user->avatar_original) : (function_exists('static_asset') ? static_asset('assets/img/avatar-place.png') : null)),
                    'shopSlug' => $shop?->slug,
                ];
            })->values()->all();

            return response()->json([
                'status' => 'success',
                'messages' => $messages,
            ]);
        }

        return view('frontend.partials.messages', compact('conversation'));
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function admin_show($id)
    {
        $conversation = Conversation::findOrFail(decrypt($id));
        if ($conversation->sender_id == Auth::user()->id) {
            $conversation->sender_viewed = 1;
        } elseif ($conversation->receiver_id == Auth::user()->id) {
            $conversation->receiver_viewed = 1;
        }
        $conversation->save();
        return view('backend.support.conversations.show', compact('conversation'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $conversation = Conversation::findOrFail(decrypt($id));
        $conversation->messages()->delete();

        if (Conversation::destroy(decrypt($id))) {
            flash(translate('Conversation has been deleted successfully'))->success();
            return back();
        }
    }
}
