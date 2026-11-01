@php
    $caseWorkflow = app(\App\Services\SupportCaseWorkflow::class);
    $caseSummary = $caseWorkflow->summary($ticket, $staffView ?? false);
    $caseProgress = $caseSummary['progress'] ?? null;
@endphp
<section class="border p-3 mb-3" aria-label="Support case progress">
    <h2 class="fs-16">Case progress</h2>
    <p>Owner: {{ $caseProgress ? ($caseProgress->owner->name ?? 'Owner record unavailable') : 'Awaiting staff assignment' }}</p>
    @if($caseSummary['owner_unavailable'] ?? false)<p role="status">This case needs an available staff owner.</p>@endif
    <p>Next update: {{ $caseProgress?->next_update_at ? $caseProgress->next_update_at->format('d M Y H:i').' UTC' : 'Not scheduled yet' }}</p>
    @if($caseSummary['overdue'] ?? false)<p class="text-danger" role="status">The scheduled update is overdue and needs staff attention.</p>@endif
    @if($caseProgress?->escalated_at)<p role="status">This case has been escalated for follow-up.</p>@endif
    @if(($staffView ?? false) && $caseSummary['ready'])
        @can('reply_to_support_tickets')
            @php $caseOwners = $caseWorkflow->owners(request()->user()); @endphp
            <form method="POST" action="{{ route('support_ticket.progress', ['ticket'=>$ticket->id]) }}">
                @csrf
                <label for="case-owner">Accountable owner</label>
                <select id="case-owner" name="owner_id" class="form-control mb-2" required>
                    <option value="">Select an authorized owner</option>
                    @foreach($caseOwners as $caseOwner)<option value="{{ $caseOwner->id }}" @selected((string)old('owner_id',$caseProgress?->owner_id)===(string)$caseOwner->id)>{{ $caseOwner->name }}</option>@endforeach
                </select>
                <label for="case-next-update">Next update (UTC, optional)</label>
                <input id="case-next-update" type="datetime-local" name="next_update_at" class="form-control mb-2" value="{{ old('next_update_at',$caseProgress?->next_update_at?->format('Y-m-d\TH:i')) }}">
                <label for="case-progress-reason">Internal handoff or escalation reason</label>
                <textarea id="case-progress-reason" name="reason" class="form-control mb-2" required maxlength="2000">{{ old('reason') }}</textarea>
                @foreach(['owner_id','next_update_at','reason','action'] as $caseField)@error($caseField)<p class="text-danger" role="alert">{{ $message }}</p>@enderror @endforeach
                <button type="submit" name="action" value="assign" class="btn btn-primary">Record owner and next update</button>
                <button type="submit" name="action" value="escalate" class="btn btn-light">Escalate to selected owner</button>
            </form>
        @endcan
        <details class="mt-3"><summary>Ownership and escalation history</summary>
            <ul>@forelse($caseSummary['events'] as $caseEvent)<li>{{ $caseEvent->created_at }} UTC — {{ $caseEvent->action }}: {{ $caseEvent->reason }}</li>@empty<li>No changes recorded yet.</li>@endforelse</ul>
        </details>
    @endif
</section>
