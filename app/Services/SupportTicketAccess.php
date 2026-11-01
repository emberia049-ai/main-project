<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\DB;

class SupportTicketAccess
{
    public function actor(?User $user, string $role): User
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned && $user->user_type === $role, 403);
        return $user;
    }

    public function staff(?User $user, bool $reply = false): User
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned
            && in_array($user->user_type, ['admin', 'staff'], true)
            && $user->can('view_all_support_tickets') && (!$reply || $user->can('reply_to_support_tickets')), 403);
        return $user;
    }

    public function own(?User $user, string $role, $id): Ticket
    {
        $user = $this->actor($user, $role);
        $this->id($id);
        return Ticket::where('user_id', $user->getAuthIdentifier())->findOrFail($id);
    }

    public function readable(?User $user, $id): Ticket
    {
        abort_unless($user && $user->getAuthIdentifier() !== null && !$user->banned,403);
        $query = Ticket::query();
        if (in_array($user->user_type,['customer','seller'],true)) { $query->where('user_id',$user->getAuthIdentifier()); }
        else { $this->staff($user); }
        $this->id($id);
        return $query->findOrFail($id);
    }

    public function viewed(?User $user, string $role, $encryptedId, bool $staff = false): Ticket
    {
        $staff ? $this->staff($user) : $this->actor($user, $role);
        abort_unless(is_string($encryptedId), 404);
        try { $id = decrypt($encryptedId); } catch (DecryptException $e) { abort(404); }
        $this->id($id);
        $query = Ticket::query();
        if (!$staff) { $query->where('user_id', $user->getAuthIdentifier()); }
        return DB::transaction(function () use ($query, $id, $staff) {
            $ticket = $query->lockForUpdate()->findOrFail($id);
            $ticket->{$staff ? 'viewed' : 'client_viewed'} = 1;
            $ticket->save();
            $ticket->load('ticketreplies');
            return $ticket;
        });
    }

    public function reply(?User $user, string $role, array $input, bool $staff = false): TicketReply
    {
        $staff ? $this->staff($user, true) : $this->actor($user, $role);
        $id = $input['ticket_id'] ?? null; $this->id($id);
        // Ownership precedes validation, attachment lookup and all mutations.
        $query = Ticket::query();
        if (!$staff) { $query->where('user_id', $user->getAuthIdentifier()); }
        $query->findOrFail($id);
        $rules = ['reply' => 'required|string|max:20000'];
        if ($staff) { $rules['status'] = 'required|in:pending,open,solved'; }
        app(Factory::class)->make($input, $rules)->validate();
        $attachments = app(SupportAttachments::class);
        $files = $attachments->validate($input);
        $content = app(SupportRichText::class)->clean($input['reply']);
        abort_unless(trim(html_entity_decode(strip_tags($content))) !== '',422,'Please enter a message.');
        $written = [];
        try { return DB::transaction(function () use ($query, $id, $user, $input, $files, $staff, $attachments, $content, &$written) {
            $ticket = $query->lockForUpdate()->findOrFail($id);
            $reply = new TicketReply();
            $reply->ticket_id = $ticket->id; $reply->user_id = $user->getAuthIdentifier();
            $reply->reply = $content; $reply->files = null; $reply->save();
            $attachments->store($files,$ticket,$user,$reply,$written);
            $ticket->{$staff ? 'client_viewed' : 'viewed'} = 0;
            $ticket->status = $staff ? $input['status'] : 'pending'; $ticket->save();
            if ($staff) { app(SupportCaseWorkflow::class)->onStaffReply($user,$ticket); }
            $reply->setRelation('ticket', $ticket);
            return $reply;
        }); } catch (\Throwable $e) { $attachments->rollback($written); throw $e; }
    }

    public function create(?User $user, string $role, array $input): Ticket
    {
        $user = $this->actor($user, $role);
        app(Factory::class)->make($input, ['subject' => 'required|string|max:255', 'details' => 'required|string|max:20000'])->validate();
        $attachments = app(SupportAttachments::class);
        $files = $attachments->validate($input);
        $content = app(SupportRichText::class)->clean($input['details']);
        abort_unless(trim(html_entity_decode(strip_tags($content))) !== '',422,'Please enter a message.');
        $written = [];
        try { return DB::transaction(function () use ($user,$input,$attachments,$files,$content,&$written) {
        $ticket = new Ticket();
        $ticket->code = (string) time().random_int(100000, 999999);
        $ticket->user_id = $user->getAuthIdentifier(); $ticket->subject = $input['subject']; $ticket->details = $content;
        $ticket->files = null; $ticket->status = 'pending'; $ticket->viewed = 0; $ticket->client_viewed = 1; $ticket->save();
        $attachments->store($files,$ticket,$user,null,$written);
        return $ticket;
        }); } catch (\Throwable $e) { $attachments->rollback($written); throw $e; }
    }

    private function id($id): void
    {
        abort_unless((is_int($id) || is_string($id)) && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false, 404);
    }
}
