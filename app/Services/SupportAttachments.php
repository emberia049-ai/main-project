<?php

namespace App\Services;

use App\Models\SupportAttachment;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SupportAttachments
{
    public function ready(): bool { return Schema::hasTable('support_attachments'); }

    public function validate(array $input): array
    {
        // Legacy media IDs represent publicly served files. Do not copy/link them as supposedly private evidence.
        abort_unless(($input['attachments'] ?? null) === null || $input['attachments'] === '', 409, 'Please upload support files using the private attachment field.');
        app(Factory::class)->make($input, ['support_files'=>'nullable|array|max:5', 'support_files.*'=>'required|file|max:10240|mimetypes:image/jpeg,image/png,image/gif,image/webp,application/pdf,text/plain'])->validate();
        $files = $input['support_files'] ?? [];
        if ($files) { abort_unless($this->ready(), 409, 'Private support attachments are not configured.'); }
        return $files;
    }

    public function store(array $files, Ticket $ticket, User $actor, ?TicketReply $reply, array &$written): void
    {
        if (!$files) { return; }
        $disk = $this->disk();
        $disk->makeDirectory('attachments');
        $disk = $this->disk();
        $root = realpath($disk->path(''));
        $directory = realpath($disk->path('attachments'));
        abort_unless($root && $directory && $this->inside($directory, $root), 409, 'Unsafe private storage directory.');
        foreach ($files as $file) {
            $key = 'attachments/'.bin2hex(random_bytes(24)); $written[] = $key;
            $stream = fopen($file->getRealPath(), 'rb');
            try { abort_unless($disk->put($key, $stream, ['visibility'=>'private']), 500, 'Private attachment storage failed.'); }
            finally { if (is_resource($stream)) { fclose($stream); } }
            $item = new SupportAttachment();
            $item->ticket_id = $ticket->id; $item->ticket_reply_id = $reply?->id; $item->user_id = $actor->getAuthIdentifier();
            $item->storage_key = $key; $item->mime = $file->getMimeType();
            $extension = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp','application/pdf'=>'pdf','text/plain'=>'txt'][$item->mime];
            $name = basename(str_replace('\\','/',$file->getClientOriginalName()));
            $name = preg_replace('/[\x00-\x1f\x7f]/u', '', $name) ?? '';
            $item->name = mb_substr(pathinfo($name, PATHINFO_FILENAME) ?: 'attachment', 0, 180).'.'.$extension;
            $item->size = $file->getSize(); $item->sha256 = hash_file('sha256',$file->getRealPath()); $item->save();
        }
    }

    public function rollback(array $written): void
    {
        foreach ($written as $key) {
            if (preg_match('/^attachments\/[a-f0-9]{48}$/D',$key)) { $this->disk()->delete($key); }
        }
    }

    public function forMessage(Ticket $ticket, ?int $replyId = null)
    {
        if (!$this->ready()) { return collect(); }
        return SupportAttachment::where('ticket_id',$ticket->id)->where('ticket_reply_id',$replyId)->get();
    }

    /** Caller must first authorize and load the owning ticket. Never accept a disk/path from the request. */
    public function download(Ticket $ticket, $id): BinaryFileResponse
    {
        abort_unless((is_int($id)||is_string($id)) && filter_var($id,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) !== false,404);
        abort_unless($this->ready(),404);
        $item = SupportAttachment::where('ticket_id',$ticket->id)->findOrFail($id);
        abort_unless(preg_match('/^attachments\/[a-f0-9]{48}$/D',$item->storage_key),404);
        $disk = $this->disk(); $root = realpath($disk->path('')); $path = realpath($disk->path($item->storage_key));
        abort_unless($root && $path && $this->inside($path,$root) && is_file($path) && !is_link($disk->path($item->storage_key)),404);
        abort_unless(filesize($path) <= 10485760 && (int) $item->size === filesize($path) && hash_equals($item->sha256,hash_file('sha256',$path)),404);
        $response = new BinaryFileResponse($path);
        $response->setContentDisposition('attachment',$item->name,'attachment.bin');
        $response->headers->set('Content-Type','application/octet-stream');
        $response->headers->set('Cache-Control','private, no-store');
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Content-Security-Policy','sandbox');
        return $response;
    }

    private function disk()
    {
        abort_unless(config('filesystems.disks.support_private.driver') === 'local',409, 'A private local support disk is required.');
        $disk = Storage::disk('support_private');
        $configured = realpath($disk->path(''));
        $public = realpath(public_path());
        if ($configured && $public) { abort_if($this->normalize($configured) === $this->normalize($public) || $this->inside($configured,$public),409,'Support storage must be outside the public root.'); }
        return $disk;
    }

    private function inside(string $path, string $root): bool
    {
        return str_starts_with($this->normalize($path),$this->normalize($root).'/');
    }

    private function normalize(string $path): string
    {
        $path=rtrim(str_replace('\\','/',$path),'/');
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    }
}
