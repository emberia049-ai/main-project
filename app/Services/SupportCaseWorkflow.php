<?php

namespace App\Services;

use App\Models\SupportCaseProgress;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SupportCaseWorkflow
{
    public function ready(): bool { return Schema::hasTable('support_case_progress') && Schema::hasTable('support_case_events'); }

    /** Called only inside the staff reply's existing ticket transaction/lock. */
    public function onStaffReply(User $actor, Ticket $ticket): void
    {
        app(SupportTicketAccess::class)->staff($actor,true);
        abort_unless(DB::connection()->transactionLevel()>0,409,'Staff ownership must be recorded with the reply transaction.');
        if (!$this->ready() || SupportCaseProgress::where('ticket_id',$ticket->id)->exists()) { return; }
        $progress=new SupportCaseProgress(); $progress->ticket_id=$ticket->id; $progress->owner_id=$actor->getAuthIdentifier(); $progress->save();
        $this->event($actor,$progress,'first_response','Accountable owner assigned on first staff reply.',[]);
    }

    public function update(?User $actor,$ticketId,array $input): SupportCaseProgress
    {
        app(SupportTicketAccess::class)->staff($actor,true);
        abort_if(env('DEMO_MODE') === 'On',403,'Support cases cannot be changed in demo mode.');
        abort_unless((is_int($ticketId)||is_string($ticketId)) && filter_var($ticketId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) !== false,404);
        Ticket::findOrFail($ticketId);
        abort_unless($this->ready(),409,'Support case workflow is not configured.');
        app(Factory::class)->make($input,['owner_id'=>'required|integer|min:1','next_update_at'=>'required_if:action,escalate|nullable|date_format:Y-m-d\TH:i','action'=>'required|in:assign,escalate','reason'=>'required|string|max:2000'])->validate();
        $next=empty($input['next_update_at'])?null:CarbonImmutable::createFromFormat('Y-m-d\TH:i',$input['next_update_at'],'UTC')->startOfMinute();
        abort_unless(!$next || $next->isFuture(),422,'The next update must be in the future (UTC).');
        return DB::transaction(function() use($actor,$ticketId,$input,$next) {
            Ticket::whereKey($ticketId)->lockForUpdate()->firstOrFail();
            $owner=User::whereKey($input['owner_id'])->lockForUpdate()->firstOrFail(['id','name','user_type','banned']);
            app(SupportTicketAccess::class)->staff($owner,true);
            $progress=SupportCaseProgress::where('ticket_id',$ticketId)->lockForUpdate()->first();
            $before=$progress?$this->state($progress):[];
            if (!$progress) { $progress=new SupportCaseProgress(); $progress->ticket_id=$ticketId; }
            $progress->owner_id=$owner->id; $progress->next_update_at=$next;
            if ($input['action']==='escalate') {
                $progress->escalated_at=$progress->escalated_at ?? now()->utc(); $progress->escalation_reason=$input['reason'];
            }
            $progress->save(); $this->event($actor,$progress,$input['action'],$input['reason'],$before);
            return $progress;
        });
    }

    /** Ticket must have been loaded through an authorized controller/service. */
    public function summary(Ticket $ticket,bool $staffView=false): array
    {
        if ($staffView) { app(SupportTicketAccess::class)->staff(request()->user()); }
        if (!$this->ready()) { return ['ready'=>false]; }
        $progress=SupportCaseProgress::with('owner:id,name,banned,user_type')->select('id','ticket_id','owner_id','next_update_at','escalated_at')->where('ticket_id',$ticket->id)->first();
        return ['ready'=>true,'progress'=>$progress,'overdue'=>$progress && $progress->next_update_at && $progress->next_update_at->isPast(),
            'owner_unavailable'=>$progress && (!$progress->owner || $progress->owner->banned || !in_array($progress->owner->user_type,['staff','admin'],true)),
            'events'=>$staffView ? DB::table('support_case_events')->where('ticket_id',$ticket->id)->orderByDesc('id')->limit(10)->get() : collect()];
    }

    public function owners(?User $actor)
    {
        app(SupportTicketAccess::class)->staff($actor,true);
        return User::whereIn('user_type',['staff','admin'])->where('banned',0)->get(['id','name','user_type','banned'])->filter(fn($user)=>$user->can('view_all_support_tickets') && $user->can('reply_to_support_tickets'));
    }
    private function state(SupportCaseProgress $progress): array
    {
        return ['owner_id'=>$progress->owner_id,'next_update_at'=>$progress->next_update_at?->utc()->toIso8601String(),'escalated_at'=>$progress->escalated_at?->utc()->toIso8601String(),'escalation_reason'=>$progress->escalation_reason];
    }
    private function event(User $actor,SupportCaseProgress $progress,string $action,string $reason,array $before): void
    {
        DB::table('support_case_events')->insert(['ticket_id'=>$progress->ticket_id,'actor_id'=>$actor->getAuthIdentifier(),'action'=>$action,'reason'=>$reason,'before_state'=>json_encode($before,JSON_THROW_ON_ERROR),'after_state'=>json_encode($this->state($progress),JSON_THROW_ON_ERROR),'created_at'=>now()->utc()]);
    }
}
