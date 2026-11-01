<?php

namespace App\Http\Controllers\Api\V2;

use App\Models\ClubPoint;
use App\Http\Resources\V2\ClubpointCollection;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClubpointController extends Controller
{
    public function get_list()
    {
        $club_points = ClubPoint::where('user_id', auth()->user()->id)->latest()->paginate(10);

        return new ClubpointCollection($club_points);
    }

    public function convert_into_wallet(Request $request)
    {
        $rate = floatval(get_setting('club_point_convert_rate'));
        if ($rate <= 0) {
            return response()->json([
                'success' => false,
                'message' => translate('Invalid point conversion rate configured')
            ], 422);
        }

        try {
            $converted = DB::transaction(function () use ($request, $rate) {
                $club_point = ClubPoint::where('id', $request->id)
                    ->where('user_id', auth()->id())
                    ->lockForUpdate()
                    ->first();

                if (!$club_point || $club_point->convert_status != 0) {
                    return false;
                }

                $amount = 0;
                foreach ($club_point->club_point_details as $club_point_detail) {
                    if ($club_point_detail->refunded == 0) {
                        $club_point_detail->converted_amount = floatval($club_point_detail->point / $rate);
                        $club_point_detail->save();
                        $amount += $club_point_detail->converted_amount;
                    }
                }

                if ($amount > 0) {
                    $wallet = new Wallet;
                    $wallet->user_id = auth()->id();
                    $wallet->amount = $amount;
                    $wallet->payment_method = 'Club Point Convert';
                    $wallet->payment_details = 'Club Point Convert';
                    $wallet->save();

                    $user = User::where('id', auth()->id())->lockForUpdate()->first();
                    if ($user) {
                        $user->balance = $user->balance + $amount;
                        $user->save();
                    }
                }

                $club_point->convert_status = 1;
                $club_point->save();

                return true;
            });

            if (!$converted) {
                return response()->json([
                    'success' => false,
                    'message' => translate('Points already converted or not found')
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => translate('Points converted to wallet successfully')
            ]);
        } catch (\Throwable $e) {
            Log::error('Clubpoint conversion failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => translate('Points conversion failed. Please try again.')
            ], 500);
        }
    }
}
