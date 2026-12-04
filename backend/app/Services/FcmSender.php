<?php
namespace App\Services;

use App\Models\FirebaseCredential;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FcmSender
{
    private function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    private function credentials(): array
    {
        // Dashboard credentials take precedence; preserve legacy server configuration.
        $saved = FirebaseCredential::query()->find(1);
        if ($saved) {
            return [$saved->project_id, json_decode($saved->service_account, true, 32, JSON_THROW_ON_ERROR)];
        }
        $file = config('schoolpdf.service_account_file');
        $project = config('schoolpdf.firebase_project');
        if (!$file || !$project || !is_file($file)) {
            throw new RuntimeException('Firebase service account is not configured');
        }
        return [$project, json_decode((string) file_get_contents($file), true, 32, JSON_THROW_ON_ERROR)];
    }

    public function verifyServiceAccount(string $json): void
    {
        $this->oauthToken(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
    }

    private function oauthToken(array $account): string
    {
        if (empty($account['client_email']) || empty($account['private_key'])) {
            throw new RuntimeException('Invalid Firebase service account');
        }
        $now = time();
        $claim = [
            'iss'=>$account['client_email'],
            'scope'=>'https://www.googleapis.com/auth/firebase.messaging',
            'aud'=>'https://oauth2.googleapis.com/token',
            'iat'=>$now, 'exp'=>$now+3000,
        ];
        $unsigned = $this->b64(json_encode(['alg'=>'RS256','typ'=>'JWT'], JSON_THROW_ON_ERROR))
            .'.'.$this->b64(json_encode($claim, JSON_THROW_ON_ERROR));
        if (!openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Firebase OAuth signing failed');
        }
        $response = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'=>$unsigned.'.'.$this->b64($signature),
        ]);
        if (!$response->successful()) throw new RuntimeException('Firebase OAuth returned HTTP '.$response->status());
        $token = $response->json('access_token');
        if (!is_string($token) || $token === '') throw new RuntimeException('Firebase OAuth token missing');
        return $token;
    }

    public function send(string $token, string $title, string $body): string
    {
        [$project, $account] = $this->credentials();
        $accessToken = $this->oauthToken($account);
        $response = Http::withToken($accessToken)->timeout(20)->post(
            'https://fcm.googleapis.com/v1/projects/'.rawurlencode($project).'/messages:send',
            ['message'=>[
                'token'=>$token,
                'notification'=>['title'=>$title,'body'=>$body],
                'android'=>['notification'=>['channel_id'=>'schoolpdf_updates']],
                'apns'=>['payload'=>['aps'=>['sound'=>'default']]],
            ]]
        );
        if (!$response->successful()) {
            // Never log or return private keys, tokens, or the upload itself.
            throw new RuntimeException('FCM send HTTP '.$response->status().': '.
                substr((string) $response->json('error.status'), 0, 100));
        }
        return (string) $response->json('name', '');
    }
}
