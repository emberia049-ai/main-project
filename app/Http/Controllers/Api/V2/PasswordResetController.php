<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\OtpConfiguration;
use App\Notifications\ApiPasswordResetCodeNotification;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\SendSmsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PasswordResetController extends Controller
{
    public function forgetRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'send_code_by' => ['required', Rule::in(['email', 'phone'])],
            'email_or_phone' => [
                'required', 'string', 'max:255',
                Rule::when($request->send_code_by === 'email', ['email']),
            ],
        ]);
        if ($validator->fails()) {
            return response()->json(['result' => false, 'message' => $validator->errors()->all()], 422);
        }

        $user = $this->findUser($request->send_code_by, $request->email_or_phone);
        if (!$user) {
            return response()->json(['result' => false, 'message' => translate('User is not found')], 404);
        }

        if (!$this->issueResetCode($user, $request->send_code_by)) {
            return response()->json(['result' => false, 'message' => translate('The password reset code could not be sent. Please try again later.')], 503);
        }

        return response()->json([
            'result' => true,
            'message' => translate('A code is sent')
        ], 200);
    }

    public function confirmReset(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'verification_code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);
        if ($validator->fails()) {
            return response()->json(['result' => false, 'message' => $validator->errors()->all()], 422);
        }

        $expiryMinutes = max(1, (int) config('auth.passwords.users.expire', 60));
        $tokenHash = hash('sha256', $request->verification_code);
        $reset = DB::table('api_password_resets')
            ->where('token_hash', $tokenHash)
            ->where('created_at', '>=', now()->subMinutes($expiryMinutes))
            ->first();

        if (!$reset) {
            return response()->json(['result' => false, 'message' => translate('No valid reset code was found')], 422);
        }

        DB::transaction(function () use ($reset, $request): void {
            $expiryMinutes = max(1, (int) config('auth.passwords.users.expire', 60));
            $lockedReset = DB::table('api_password_resets')
                ->where('id', $reset->id)
                ->where('created_at', '>=', now()->subMinutes($expiryMinutes))
                ->lockForUpdate()
                ->first();
            abort_unless($lockedReset, 422, translate('No valid reset code was found'));

            $user = User::whereKey($lockedReset->user_id)->lockForUpdate()->first();
            abort_unless($user, 422, translate('No valid reset code was found'));

            $user->password = Hash::make($request->password);
            $user->save();
            DB::table('api_password_resets')->where('user_id', $user->id)->delete();
        });

        return response()->json(['result' => true, 'message' => translate('Your password is reset.Please login')], 200);
    }

    public function resendCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'verify_by' => ['required', Rule::in(['email', 'phone'])],
            'email_or_phone' => [
                'required', 'string', 'max:255',
                Rule::when($request->verify_by === 'email', ['email']),
            ],
        ]);
        if ($validator->fails()) {
            return response()->json(['result' => false, 'message' => $validator->errors()->all()], 422);
        }

        $user = $this->findUser($request->verify_by, $request->email_or_phone);
        if (!$user) {
            return response()->json(['result' => false, 'message' => translate('User is not found')], 404);
        }
        if (!$this->issueResetCode($user, $request->verify_by)) {
            return response()->json(['result' => false, 'message' => translate('The password reset code could not be sent. Please try again later.')], 503);
        }

        return response()->json([
            'result' => true,
            'message' => translate('A code is sent again'),
        ], 200);
    }

    private function findUser(string $method, string $identifier): ?User
    {
        return $method === 'email'
            ? User::where('email', $identifier)->first()
            : User::where('phone', $identifier)->first();
    }

    private function issueResetCode(User $user, string $method): bool
    {
        $expiryMinutes = max(1, (int) config('auth.passwords.users.expire', 60));
        DB::table('api_password_resets')->where('created_at', '<', now()->subMinutes($expiryMinutes))->delete();
        DB::table('api_password_resets')->where('user_id', $user->id)->delete();

        // Keep the established six-digit mobile API contract while storing only a hash.
        $inserted = false;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = (string) random_int(100000, 999999);
            $tokenHash = hash('sha256', $code);
            if (DB::table('api_password_resets')->where('token_hash', $tokenHash)->exists()) {
                continue;
            }
            try {
                DB::table('api_password_resets')->insert([
                    'user_id' => $user->id,
                    'token_hash' => $tokenHash,
                    'created_at' => now(),
                ]);
                $inserted = true;
                break;
            } catch (\Illuminate\Database\QueryException $exception) {
                // Another concurrent issue may claim this globally unique six-digit code.
                if (!in_array((string) $exception->getCode(), ['19', '23000'], true)) {
                    throw $exception;
                }
            }
        }
        if (!$inserted) {
            throw new \RuntimeException('Unable to allocate a unique password reset code.');
        }

        try {
            if ($method === 'email') {
                Notification::send($user, new ApiPasswordResetCodeNotification($code, $expiryMinutes));
            } else {
                $provider = OtpConfiguration::where('value', 1)->first();
                if (!$provider || !$user->phone) {
                    throw new \RuntimeException('No active SMS provider or phone number is configured.');
                }
                app(SendSmsService::class)->sendSMS(
                    $user->phone,
                    (string) env('MESSGAE_FROM', ''),
                    translate('Your password reset code is:').' '.$code,
                    'password_reset'
                );
            }

            return true;
        } catch (\Throwable $exception) {
            DB::table('api_password_resets')->where('user_id', $user->id)->delete();
            Log::warning('API password reset code delivery failed.', [
                'user_id' => $user->id,
                'method' => $method,
                'exception' => get_class($exception),
            ]);
            return false;
        }
    }
}
