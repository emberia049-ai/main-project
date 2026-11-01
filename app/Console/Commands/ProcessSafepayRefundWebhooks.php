<?php

namespace App\Console\Commands;

use App\Services\RefundTrustedEvidence;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ProcessSafepayRefundWebhooks extends Command
{
    protected $signature = 'refunds:process-safepay-webhooks {--limit=50}';
    protected $description = 'Process authenticated Safepay events already stored in the durable inbox';

    public function handle(RefundTrustedEvidence $producer): int
    {
        $limit = min(500, max(1, (int) $this->option('limit')));
        $events = DB::table('safepay_webhook_events')->whereNull('processed_at')
            ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')->limit($limit)->get();
        $failed = 0;
        foreach ($events as $event) {
            try { $producer->processWebhook($event); }
            catch (\Throwable $e) {
                $failed++;
                $attempt = min(1000000, (int) $event->attempt_count + 1);
                $delay = min(3600, 2 ** min(12, $attempt));
                DB::table('safepay_webhook_events')->where('id', $event->id)
                    ->update(['processing_error' => mb_substr($e->getMessage(), 0, 255), 'attempt_count' => $attempt,
                        'next_attempt_at' => now()->addSeconds($delay)]);
            }
        }
        $this->info('Processed '.($events->count() - $failed).'; failed '.$failed.'.');
        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
