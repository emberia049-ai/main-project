<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Services\PaymentConfirmation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Authoritative payment confirmation endpoint.
 *
 * Authentication is the gateway's own signature over the exact raw body, and
 * the confirmation path is idempotent, so a replayed delivery credits nothing
 * twice. Only the normalized status from a verified event is trusted.
 */
class PaymentGatewayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, PaymentConfirmation $confirmation): JsonResponse
    {
        $rawBody = $request->getContent();

        try {
            $result = $confirmation->processWebhook($gateway, $rawBody, $request->headers->all());
        } catch (HttpException $exception) {
            // Bad signatures and malformed bodies are rejected, never applied.
            return response()->json([
                'received' => false,
                'reason' => $exception->getMessage(),
            ], $exception->getStatusCode());
        }

        return response()->json([
            'received' => true,
            'status' => $result->status,
        ]);
    }
}
