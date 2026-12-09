<?php

namespace App\Http\Controllers\Api;

use App\Models\AdApproval;
use App\Models\AdSetting;
use App\Models\RewardedAdAttempt;
use App\Services\AdMobSsvVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RewardedSsvController {
    public function issue(Request $request): JsonResponse {
        $data = $request->validate([
            'platform' => 'required|in:android,ios',
            'game' => 'required|in:xo,math,words,sudoku',
        ]);
        if (!AdApproval::isApproved() || config('schoolpdf.ads_emergency_stop')) {
            return response()->json(['error'=>'rewarded_disabled'], 403);
        }
        $setting = AdSetting::where('provider', 'admob')
            ->where('platform', $data['platform'])
            ->where('enabled', true)
            ->where('rewarded_enabled', true)->first();
        if (!$setting || !$setting->rewarded_unit_id) {
            return response()->json(['error'=>'rewarded_unavailable'], 403);
        }
        $token = bin2hex(random_bytes(32));
        RewardedAdAttempt::create([
            'token_hash'=>hash('sha256', $token),
            'ad_unit_id'=>$setting->rewarded_unit_id,
            'platform'=>$data['platform'],
            'game'=>$data['game'],
            'expires_at'=>now()->addDay(),
        ]);
        return response()->json(['custom_data'=>$token])
            ->header('Cache-Control','no-store');
    }

    public function status(string $token): JsonResponse {
        if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            return response()->json(['verified'=>false], 404);
        }
        $attempt = RewardedAdAttempt::where('token_hash', hash('sha256',$token))
            ->where('expires_at','>',now())->first();
        if (!$attempt) return response()->json(['verified'=>false], 404);
        return response()->json(['verified'=>$attempt->verified_at !== null])
            ->header('Cache-Control','no-store');
    }

    public function callback(Request $request, AdMobSsvVerifier $verifier): JsonResponse {
        try {
            // QUERY_STRING must remain byte-for-byte identical to what AdMob signed.
            $claims = $verifier->verify((string)$request->server('QUERY_STRING', ''));
        } catch (InvalidArgumentException $e) {
            return response()->json(['error'=>'invalid_signature'], 403);
        } catch (RuntimeException $e) {
            // Google may retry if keys were temporarily unreachable.
            return response()->json(['error'=>'verifier_unavailable'], 503);
        }

        $token = $claims['custom_data'] ?? null;
        $transaction = $claims['transaction_id'];
        $timestamp = $claims['timestamp'];

        // Validate the signed callback shape even when it is only a URL probe.
        // The console does not create a game reward attempt and its optional
        // custom_data may be entirely absent.
        if (!preg_match('/\A[a-fA-F0-9]{16,128}\z/D', $transaction) ||
            !preg_match('/\A[0-9]{10,16}\z/D', $timestamp) ||
            !ctype_digit($claims['reward_amount']) || (int)$claims['reward_amount'] < 1) {
            return response()->json(['error'=>'invalid_reward'], 403);
        }
        if ($token === null || !preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            // Signed Google setup probe, NOT a creditable reward. This can
            // safely be 200 without permitting unauthenticated reward claims.
            return response()->json(['ok'=>true, 'rewarded'=>false])
                ->header('Cache-Control','no-store');
        }
        // A live SDK-issued attempt additionally requires a recent timestamp,
        // approved ad unit and server-generated nonce.
        if (!preg_match('/\A[0-9]{13}\z/D', $timestamp) ||
            abs((int)$timestamp - (int)(microtime(true)*1000)) > 86400000) {
            return response()->json(['error'=>'invalid_reward'], 403);
        }
        try {
            $accepted = DB::transaction(function () use ($claims,$token,$transaction) {
                $attempt=RewardedAdAttempt::where('token_hash',hash('sha256',$token))
                    ->lockForUpdate()->first();
                if (!$attempt || $attempt->expires_at->isPast()) return false;
                if ($attempt->transaction_id !== null) {
                    return hash_equals($attempt->transaction_id,$transaction);
                }
                $unit = $claims['ad_unit'];
                // AdMob callbacks may identify the unit by the numeric suffix.
                $matchesUnit = hash_equals($attempt->ad_unit_id, $unit) ||
                    (ctype_digit($unit) && str_ends_with($attempt->ad_unit_id, '/'.$unit));
                if (!$matchesUnit || !AdApproval::isApproved() ||
                    config('schoolpdf.ads_emergency_stop')) return false;
                $stillApproved = AdSetting::where('provider','admob')
                    ->where('platform',$attempt->platform)
                    ->where('enabled',true)->where('rewarded_enabled',true)
                    ->where('rewarded_unit_id',$attempt->ad_unit_id)->exists();
                if (!$stillApproved) return false;
                if (RewardedAdAttempt::where('transaction_id',$transaction)->exists()) {
                    return false;
                }
                $attempt->update([
                    'transaction_id'=>$transaction,
                    'verified_at'=>now(),
                ]);
                return true;
            });
        } catch (\Throwable $e) {
            // No plaintext callback details (including custom_data) in logs.
            return response()->json(['error'=>'temporary_failure'],503);
        }
        if (!$accepted) return response()->json(['error'=>'rejected_reward'],403);
        return response()->json(['ok'=>true])->header('Cache-Control','no-store');
    }
}
