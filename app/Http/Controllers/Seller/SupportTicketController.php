<?php

namespace App\Http\Controllers\Seller;

use App\Mail\SupportMailManager;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Auth;
use Mail;
use App\Services\SupportTicketAccess;
use Inertia\Inertia;

class SupportTicketController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = app(SupportTicketAccess::class)->actor(request()->user(), 'seller');
        $tickets = Ticket::where('user_id', $user->getAuthIdentifier())->orderBy('created_at', 'desc')->paginate(9);
        return Inertia::render('Seller/SupportTickets/Index', [
            'pageTitle' => translate('Support Ticket'),
            'sellerContext' => $this->sellerContext(),
            'tickets' => $tickets->through(static fn (Ticket $ticket): array => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'createdAt' => optional($ticket->created_at)->toDateTimeString(),
                'showUrl' => route('seller.support_ticket.show', encrypt($ticket->id)),
            ]),
            'pagination' => $this->pagination($tickets),
            'routes' => [
                'index' => route('seller.support_ticket.index'),
                'store' => route('seller.support_ticket.store'),
                'dashboard' => route('seller.dashboard'),
                'marketplace' => route('seller.market'),
                'products' => route('seller.products'),
                'imports' => route('seller.imported_products'),
                'orders' => route('seller.orders.index'),
                'shop' => route('seller.shop.index'),
                'logout' => route('logout'),
            ],
            'labels' => $this->labels(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $ticket = app(SupportTicketAccess::class)->create($request->user(), 'seller', $request->all());
        if($ticket->exists){
            $this->send_support_mail_to_admin($ticket);
            flash(translate('Ticket has been sent successfully'))->success();
            return redirect()->route('seller.support_ticket.index');
        }
        else{
            flash(translate('Something went wrong'))->error();
        }
    }

    public function send_support_mail_to_admin($ticket){
        $array['view'] = 'emails.support';
        $array['subject'] = translate('Support ticket Code is').':- '.$ticket->code;
        $array['from'] = env('MAIL_FROM_ADDRESS');
        $array['content'] = translate('Hi. A ticket has been created. Please check the ticket.');
        $array['link'] = route('support_ticket.admin_show', encrypt($ticket->id));
        $array['sender'] = $ticket->user->name;
        $array['details'] = $ticket->details;

        try {
            Mail::to(User::where('user_type', 'admin')->first()->email)->queue(new SupportMailManager($array));
        } catch (\Exception $e) {
            // dd($e->getMessage());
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
        $ticket = app(SupportTicketAccess::class)->viewed(request()->user(), 'seller', $id);
        $ticket_replies = $ticket->ticketreplies;
        $attachments = app(\App\Services\SupportAttachments::class);
        $richText = app(\App\Services\SupportRichText::class);
        return Inertia::render('Seller/SupportTickets/Show', [
            'pageTitle' => $ticket->subject,
            'sellerContext' => $this->sellerContext(),
            'ticket' => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'createdAt' => optional($ticket->created_at)->toDateTimeString(),
                'user' => ['name' => $ticket->user?->name, 'avatarUrl' => $ticket->user?->avatar_original ? uploaded_asset($ticket->user->avatar_original) : static_asset('assets/img/avatar-place.png')],
                'detailsHtml' => (string) $richText->render($ticket->details),
                'attachments' => $this->attachments($attachments, $ticket, null),
            ],
            'replies' => $ticket_replies->map(fn ($reply): array => [
                'id' => $reply->id,
                'replyHtml' => (string) $richText->render($reply->reply),
                'createdAt' => optional($reply->created_at)->toDateTimeString(),
                'user' => ['name' => $reply->user?->name, 'avatarUrl' => $reply->user?->avatar_original ? uploaded_asset($reply->user->avatar_original) : static_asset('assets/img/avatar-place.png')],
                'attachments' => $this->attachments($attachments, $ticket, (int) $reply->id),
            ])->values(),
            'routes' => [
                'index' => route('seller.support_ticket.index'),
                'replyStore' => route('seller.support_ticket.reply_store'),
                'dashboard' => route('seller.dashboard'),
                'marketplace' => route('seller.market'),
                'products' => route('seller.products'),
                'imports' => route('seller.imported_products'),
                'orders' => route('seller.orders.index'),
                'shop' => route('seller.shop.index'),
                'logout' => route('logout'),
            ],
            'labels' => $this->labels(),
        ]);
    }

    private function attachments(\App\Services\SupportAttachments $attachments, Ticket $ticket, ?int $replyId): array
    {
        return $attachments->forMessage($ticket, $replyId)->map(static fn ($attachment): array => [
            'id' => $attachment->id,
            'name' => $attachment->name,
            'url' => route('support_attachments.download', ['ticket' => $ticket->id, 'attachment' => $attachment->id]),
        ])->values()->all();
    }

    private function pagination($paginator): array
    {
        return [
            'lastPage' => $paginator->lastPage(),
            'links' => $paginator->linkCollection()->map(static fn ($link): array => [
                'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'url' => $link['url'],
                'active' => (bool) $link['active'],
            ])->values(),
        ];
    }

    private function sellerContext(?User $user = null): array
    {
        $user = $user ?? request()->user() ?? (app()->bound('auth') ? Auth::user() : null);
        $shop = null;
        if ($user && $user->exists && \Illuminate\Support\Facades\Schema::hasTable('shops')) {
            $shop = $user->shop;
        }
        return [
            'name' => $shop?->name ?: $user?->name,
            'email' => $user?->email,
            'logoUrl' => $shop?->logo ? uploaded_asset($shop->logo) : static_asset('assets/img/placeholder.jpg'),
            'type' => $user?->seller_type,
            'verified' => (int) ($shop?->verification_status ?? 0) === 1,
            'businessDirectoryEnabled' => (int) ($user?->business_directory_flag ?? 0) === 1,
        ];
    }

    private function labels(): array
    {
        $keys = [
            'dashboard' => 'Dashboard', 'businessDirectory' => 'Business Directory', 'marketplace' => 'Marketplace',
            'products' => 'Products', 'imports' => 'My Imports', 'orders' => 'Orders', 'shopSettings' => 'Shop Settings',
            'menuSearch' => 'Search in menu', 'sellerNavigation' => 'Seller navigation', 'skipToContent' => 'Skip to main content',
            'verificationRequired' => 'Seller verification is required.', 'logout' => 'Log out',
            'supportTicket' => 'Support Ticket', 'tickets' => 'Tickets', 'createTicket' => 'Create a Ticket',
            'ticketId' => 'Ticket ID', 'sendingDate' => 'Sending Date', 'subject' => 'Subject', 'status' => 'Status',
            'options' => 'Options', 'viewDetails' => 'View Details', 'pending' => 'Pending', 'open' => 'Open', 'solved' => 'Solved',
            'description' => 'Provide a detailed description', 'typeReply' => 'Type your reply', 'attachments' => 'Private attachments',
            'attachmentHelp' => 'Up to 5 files, 10 MB each. Images, PDF or text. Files are available to you and authorized support staff.',
            'cancel' => 'Cancel', 'sendTicket' => 'Send Ticket', 'sendReply' => 'Send Reply', 'reply' => 'Reply',
            'backToTickets' => 'Back to tickets', 'empty' => 'No support tickets yet.', 'pagination' => 'Support ticket pages',
        ];
        return array_map(static fn (string $value): string => translate($value), $keys);
    }

    public function ticket_reply_store(Request $request)
    {
        $ticket_reply = app(SupportTicketAccess::class)->reply($request->user(), 'seller', $request->all());
        if($ticket_reply->exists){

            flash(translate('Reply has been sent successfully'))->success();
            return back();
        }
        else{
            flash(translate('Something went wrong'))->error();
        }
    }

}
