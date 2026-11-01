<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\User;
use Auth;
use App\Models\TicketReply;
use App\Mail\SupportMailManager;
use Mail;
use App\Services\SupportTicketAccess;
use Inertia\Inertia;

class SupportTicketController extends Controller
{
    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_support_tickets'])->only(['admin_index', 'admin_show', 'admin_store']);
        $this->middleware(['permission:reply_to_support_tickets'])->only('admin_store');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $user = app(SupportTicketAccess::class)->actor(request()->user(), 'customer');
        $tickets = Ticket::where('user_id', $user->getAuthIdentifier())->orderBy('created_at', 'desc')->paginate(10);
        return Inertia::render('Customer/SupportTickets/Index', [
            'pageTitle' => translate('Support Ticket'),
            'tickets' => $tickets->through(static fn (Ticket $ticket): array => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'createdAt' => optional($ticket->created_at)->toDateTimeString(),
                'showUrl' => route('support_ticket.show', encrypt($ticket->id)),
            ])->values()->all(),
            'pagination' => [
                'links' => $tickets->linkCollection()->map(static fn ($link): array => [
                    'label' => html_entity_decode(strip_tags((string) $link['label']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                    'url' => $link['url'],
                    'active' => (bool) $link['active'],
                ])->values()->all(),
            ],
            'routes' => [
                'index' => route('support_ticket.index'),
                'store' => route('support_ticket.store'),
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function admin_index(Request $request)
    {
        app(SupportTicketAccess::class)->staff($request->user());
        $sort_search = null;
        $tickets = Ticket::orderBy('created_at', 'desc');
        if (app(\App\Services\SupportCaseWorkflow::class)->ready()) {
            $tickets->with('supportProgress.owner');
            if ($request->boolean('needs_attention')) {
                $tickets->whereIn('status',['pending','open'])->where(fn($query)=>$query
                    ->whereDoesntHave('supportProgress')->orWhereHas('supportProgress',fn($progress)=>$progress->where('next_update_at','<',now()->utc())->orWhereNotNull('escalated_at')
                        ->orWhereDoesntHave('owner',fn($owner)=>$owner->where('banned',0)->whereIn('user_type',['staff','admin']))));
            }
        }
        if ($request->has('search')) {
            $sort_search = $request->search;
            $tickets = $tickets->where('code', 'like', '%' . $sort_search . '%');
        }
        $tickets = $tickets->paginate(15);
        return view('backend.support.support_tickets.index', compact('tickets', 'sort_search'));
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
        $ticket = app(SupportTicketAccess::class)->create($request->user(), 'customer', $request->all());
        if ($ticket->exists) {
            $this->send_support_mail_to_admin($ticket);
            flash(translate('Ticket has been sent successfully'))->success();
            return redirect()->route('support_ticket.index');
        } else {
            flash(translate('Something went wrong'))->error();
        }
    }

    public function send_support_mail_to_admin($ticket)
    {
        $array['view'] = 'emails.support';
        $array['subject'] = translate('Support ticket Code is') . ':- ' . $ticket->code;
        $array['from'] = env('MAIL_FROM_ADDRESS');
        $array['content'] = translate('Hi. A ticket has been created. Please check the ticket.');
        $array['link'] = route('support_ticket.admin_show', encrypt($ticket->id));
        $array['sender'] = $ticket->user->name;
        $array['details'] = $ticket->details;
        try {
            Mail::to(get_admin()->email)->queue(new SupportMailManager($array));
        } catch (\Exception $e) {}
    }

    public function send_support_reply_email_to_user($ticket, $tkt_reply)
    {
        $array['view'] = 'emails.support';
        $array['subject'] = translate('Support ticket Code is') . ':- ' . $ticket->code;
        $array['from'] = env('MAIL_FROM_ADDRESS');
        $array['content'] = translate('Hi. You have a new response for this ticket. Please check the ticket.');
        $array['link'] = $ticket->user->user_type == 'seller' ? route('seller.support_ticket.show', encrypt($ticket->id)) : route('support_ticket.show', encrypt($ticket->id));
        $array['sender'] = $tkt_reply->user->name;
        $array['details'] = $tkt_reply->reply;

        try {
            Mail::to($ticket->user->email)->queue(new SupportMailManager($array));
        } catch (\Exception $e) {}
    }

    public function admin_store(Request $request)
    {
        $ticket_reply = app(SupportTicketAccess::class)->reply($request->user(), 'staff', $request->all(), true);
        if ($ticket_reply->exists) {
            flash(translate('Reply has been sent successfully'))->success();
            $this->send_support_reply_email_to_user($ticket_reply->ticket, $ticket_reply);
            return back();
        } else {
            flash(translate('Something went wrong'))->error();
        }
    }

    public function seller_store(Request $request)
    {
        $ticket_reply = app(SupportTicketAccess::class)->reply($request->user(), 'customer', $request->all());
        if ($ticket_reply->exists) {

            flash(translate('Reply has been sent successfully'))->success();
            return back();
        } else {
            flash(translate('Something went wrong'))->error();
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
        $ticket = app(SupportTicketAccess::class)->viewed(request()->user(), 'customer', $id);
        $ticket_replies = $ticket->ticketreplies;
        return Inertia::render('Customer/SupportTickets/Show', [
            'pageTitle' => translate('Support Ticket') . ': ' . $ticket->subject,
            'ticket' => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'subject' => $ticket->subject,
                'status' => $ticket->status,
                'createdAt' => optional($ticket->created_at)->toDateTimeString(),
                'details' => $ticket->details,
                'user' => [
                    'name' => $ticket->user?->name,
                ],
                'attachments' => $this->attachments($ticket),
            ],
            'replies' => $ticket_replies->map(fn (TicketReply $reply): array => [
                'id' => $reply->id,
                'createdAt' => optional($reply->created_at)->toDateTimeString(),
                'reply' => $reply->reply,
                'user' => [
                    'name' => $reply->user?->name,
                ],
                'attachments' => $this->attachments($ticket, $reply->id),
            ])->values()->all(),
            'routes' => [
                'index' => route('support_ticket.index'),
                'replyStore' => route('support_ticket.seller_store'),
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function admin_show($id)
    {
        $ticket = app(SupportTicketAccess::class)->viewed(request()->user(), 'staff', $id, true);
        return view('backend.support.support_tickets.show', compact('ticket'));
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
    private function attachments(Ticket $ticket, ?int $replyId = null): array
    {
        $service = app(\App\Services\SupportAttachments::class);
        if (!$service->ready()) {
            return [];
        }
        return $service->forMessage($ticket, $replyId)->map(static fn ($attachment): array => [
            'id' => $attachment->id,
            'name' => $attachment->name,
            'url' => route('support_attachments.download', ['ticket' => $ticket->id, 'attachment' => $attachment->id]),
        ])->values()->all();
    }

    private function labels(): array
    {
        $keys = [
            'supportTicket' => 'Support Ticket', 'tickets' => 'Tickets', 'createTicket' => 'Create a Ticket',
            'ticketId' => 'Ticket ID', 'sendingDate' => 'Sending Date', 'subject' => 'Subject', 'status' => 'Status',
            'options' => 'Options', 'viewDetails' => 'View Details', 'pending' => 'Pending', 'open' => 'Open', 'solved' => 'Solved',
            'description' => 'Provide a detailed description', 'typeReply' => 'Type your reply', 'attachments' => 'Private attachments',
            'attachmentHelp' => 'Up to 5 files, 10 MB each. Images, PDF or text. Files are available to you and authorized support staff.',
            'cancel' => 'Cancel', 'sendTicket' => 'Send Ticket', 'sendReply' => 'Send Reply', 'reply' => 'Reply',
            'backToTickets' => 'Back to tickets', 'empty' => 'No support tickets yet.', 'pagination' => 'Support ticket pages',
            'customerWorkspace' => 'CUSTOMER ACCOUNT / SUPPORT', 'originalTicket' => 'Original description',
        ];
        return array_map(static fn (string $value): string => translate($value), $keys);
    }

    public function destroy($id)
    {
        //
    }
}
