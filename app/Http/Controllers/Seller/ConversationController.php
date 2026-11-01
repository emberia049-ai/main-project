<?php

namespace App\Http\Controllers\Seller;

use Illuminate\Http\Request;
use App\Models\Conversation;
use App\Models\BusinessSetting;
use App\Models\Message;
use App\Models\ProductQuery;
use Auth;
use Inertia\Inertia;

class ConversationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (BusinessSetting::where('type', 'conversation_system')->first()->value == 1) {
            $conversations = Conversation::where('sender_id', Auth::user()->id)->orWhere('receiver_id', Auth::user()->id)->orderBy('updated_at', 'desc')->paginate(5);
            return Inertia::render('Seller/Conversations/Index', [
                'pageTitle' => translate('Conversations'),
                'conversations' => $conversations->through(fn ($conversation): array => [
                    'id' => $conversation->id,
                    'showUrl' => route('seller.conversations.show', encrypt($conversation->id)),
                    'title' => $conversation->title,
                    'otherParty' => $conversation->sender_id === Auth::id() ? optional($conversation->receiver)->name : optional($conversation->sender)->name,
                    'lastMessage' => optional($conversation->messages()->latest()->first())->message,
                    'unread' => $conversation->sender_id === Auth::id() ? (int) $conversation->sender_viewed === 0 : (int) $conversation->receiver_viewed === 0,
                    'updatedAt' => optional($conversation->updated_at)->format('d M, Y h:i A'),
                ]),
                'pagination' => ['links' => $conversations->linkCollection()->map(static fn ($link): array => ['label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'url' => $link['url'], 'active' => (bool) $link['active']])->values()],
                'labels' => array_map(static fn ($v): string => translate($v), ['empty' => 'No conversations found', 'pagination' => 'Conversation pages', 'unread' => 'Unread']),
            ]);
        } else {
            flash(translate('Conversation is disabled at this moment'))->warning();
            return back();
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
        return Inertia::render('Seller/Conversations/Show', [
            'pageTitle' => $conversation->title ?? translate('Conversation'),
            'conversation' => [
                'id' => $conversation->id,
                'encryptedId' => encrypt($conversation->id),
                'title' => $conversation->title,
                'messages' => $conversation->messages()->oldest()->get()->map(static fn ($message): array => [
                    'id' => $message->id,
                    'message' => $message->message,
                    'mine' => $message->user_id === Auth::id(),
                    'sender' => optional($message->user)->name,
                    'createdAt' => optional($message->created_at)->format('d M, Y h:i A'),
                ])->values()->all(),
            ],
            'routes' => [
                'index' => route('seller.conversations.index'),
                'messageStore' => route('seller.conversations.message_store'),
                'refresh' => route('seller.conversations.refresh'),
            ],
            'labels' => array_map(static fn ($v): string => translate($v), ['back' => 'Back', 'typeMessage' => 'Type your message', 'send' => 'Send', 'empty' => 'No messages yet']),
        ]);
    }

    /**
     * Refresh conversation messages for real-time polling.
     *
     * @param  \Illuminate\Http\Request  $request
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
            $messages = $conversation->messages()->oldest()->get()->map(static fn ($message): array => [
                'id' => $message->id,
                'message' => $message->message,
                'mine' => $message->user_id === Auth::id(),
                'sender' => optional($message->user)->name,
                'createdAt' => optional($message->created_at)->format('d M, Y h:i A'),
            ])->values()->all();

            return response()->json([
                'status' => 'success',
                'messages' => $messages,
            ]);
        }

        return view('frontend.partials.messages', compact('conversation'));
    }

    /**
     * Store a newly created message.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function message_store(Request $request)
    {
        $authUser = Auth::user();

        $message = new Message;
        $message->conversation_id = $request->conversation_id;
        $message->user_id = $authUser->id;
        $message->message = $request->message;
        $message->save();

        $conversation = $message->conversation;
        $conversation->sender_viewed = "0";
        $conversation->receiver_viewed = "1";
        $conversation->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => [
                    'id' => $message->id,
                    'message' => $message->message,
                    'mine' => true,
                    'sender' => $authUser->name,
                    'createdAt' => optional($message->created_at)->format('d M, Y h:i A'),
                ],
            ]);
        }

        return back();
    }
}
