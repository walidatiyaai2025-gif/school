<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

/**
 * Verify the original, unmodified raw AdMob query string using Google's
 * rotating ECDSA P-256 public keys. No query fields are trusted beforehand.
 */
class AdMobSsvVerifier {
    private const KEY_URL = 'https://www.gstatic.com/admob/reward/verifier-keys.json';

    /** @return array<string,string> verified signed claims */
    public function verify(string $raw): array {
        if (strlen($raw) > 4096 ||
            !preg_match('/\A(.+)&signature=([A-Za-z0-9_-]+)&key_id=([0-9]{1,20})\z/Ds', $raw, $m)) {
            throw new InvalidArgumentException('Malformed SSV callback');
        }
        [$all, $message, $encodedSignature, $keyId] = $m;
        // Reject duplicates: PHP's parse_str otherwise silently overwrites keys.
        $names = [];
        foreach (explode('&', $message) as $part) {
            $name = explode('=', $part, 2)[0];
            if ($name === '' || isset($names[$name]) ||
                $name === 'signature' || $name === 'key_id') {
                throw new InvalidArgumentException('Duplicate or invalid SSV claim');
            }
            $names[$name] = true;
        }
        $signature = base64_decode(strtr($encodedSignature, '-_', '+/').str_repeat(
            '=', (4 - strlen($encodedSignature) % 4) % 4), true);
        if ($signature === false || strlen($signature) < 32 || strlen($signature) > 200) {
            throw new InvalidArgumentException('Invalid SSV signature encoding');
        }

        $keys = Cache::remember('schoolpdf:admob:ssv:keys:v1', now()->addHours(6),
            function (): array {
                $response = Http::timeout(5)->get(self::KEY_URL);
                if (!$response->successful()) {
                    throw new RuntimeException('Google SSV public keys unavailable');
                }
                $data = $response->json();
                if (!is_array($data) || !isset($data['keys']) ||
                    !is_array($data['keys'])) {
                    throw new RuntimeException('Invalid SSV public key response');
                }
                $result = [];
                foreach ($data['keys'] as $item) {
                    if (!is_array($item) || !isset($item['keyId'],$item['pem'])) continue;
                    if (!preg_match('/\A[0-9]{1,20}\z/', (string)$item['keyId'])) continue;
                    if (!str_contains((string)$item['pem'], 'BEGIN PUBLIC KEY')) continue;
                    $result[(string)$item['keyId']] = (string)$item['pem'];
                }
                if (!$result) throw new RuntimeException('No valid Google SSV keys');
                return $result;
            });
        $key = $keys[$keyId] ?? null;
        if (!$key || openssl_verify($message, $signature, $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new InvalidArgumentException('Untrusted SSV signature');
        }
        parse_str($message, $claims);
        // Google AdMob's Verify URL probe omits custom_data unless the
        // tester supplies it, and real SDK callbacks may omit it as well.
        // It must NOT be mandatory for verifying the GOOGLE signature; the
        // application separately requires a server-issued token to credit a reward.
        foreach (['ad_unit', 'timestamp', 'transaction_id',
                  'reward_amount', 'reward_item'] as $required) {
            if (!isset($claims[$required]) || !is_string($claims[$required]) ||
                $claims[$required] === '') {
                throw new InvalidArgumentException('Missing signed SSV claim');
            }
        }
        return $claims;
    }
}
