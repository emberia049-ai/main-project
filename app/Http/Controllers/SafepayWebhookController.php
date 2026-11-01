<?php

namespace App\Http\Controllers;

use App\Services\SafepayWebhookInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SafepayWebhookController extends Controller
{
    public function __invoke(Request $request, SafepayWebhookInbox $inbox): JsonResponse
    {
        abort_unless(str_starts_with(strtolower((string) $request->header('Content-Type')), 'application/json'), 415);
        $event = $inbox->accept($request->getContent(), $request->headers->all());
        return response()->json(['received' => true, 'event_id' => $event->event_id]);
    }
}
