<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Prevent public API callers from choosing another customer's cart identity.
 * Guest cart IDs remain bearer capabilities and must be kept private by clients.
 */
class BindApiCartIdentity
{
    public function handle(Request $request, Closure $next)
    {
        $requestedUserId = $request->input('user_id');
        $actor = $request->user('sanctum');
        if ($actor !== null) {
            $request->setUserResolver(static fn ($guard = null) => $actor);
            $request->merge(['user_id' => $actor->getAuthIdentifier()]);
            $request->request->remove('temp_user_id');
        }
        if ($requestedUserId !== null && $requestedUserId !== '') {
            if ($actor === null) {
                return response()->json(['result' => false, 'message' => 'Authentication required'], 401);
            }
            if ((string) $actor->getAuthIdentifier() !== (string) $requestedUserId) {
                return response()->json(['result' => false, 'message' => 'Cart access denied'], 403);
            }
        }

        return $next($request);
    }
}
