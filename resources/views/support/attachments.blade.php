@foreach(app(\App\Services\SupportAttachments::class)->forMessage($ticket, $replyId ?? null) as $attachment)
    <a href="{{ route('support_attachments.download', ['ticket'=>$ticket->id,'attachment'=>$attachment->id]) }}" class="badge badge-lg badge-inline badge-light mb-1">{{ $attachment->name }}</a>
@endforeach
@if(!empty($legacyFiles))<p class="text-secondary">Older attachments are awaiting privacy review. Please attach them again using the private file field if needed.</p>@endif
