<?php
namespace App\Http\Controllers\Admin;

use App\Models\FirebaseCredential;
use App\Services\FcmSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

final class FirebaseSettingsController
{
    public function index()
    {
        return view('admin.firebase', [
            'settings' => FirebaseCredential::query()->find(1),
        ]);
    }

    public function save(Request $request, FcmSender $sender)
    {
        $request->validate(['service_account' => ['required', 'file', 'max:128']]);
        $upload = $request->file('service_account');
        $raw = file_get_contents($upload->getRealPath());
        if (!is_string($raw) || strlen($raw) > 131072) {
            throw ValidationException::withMessages(['service_account'=>'The Firebase JSON file is invalid or too large.']);
        }
        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw ValidationException::withMessages(['service_account'=>'Upload a valid Firebase service-account JSON file.']);
        } finally {
            unset($raw);
        }
        $expected = (string) config('schoolpdf.firebase_project', 'schoolpdf-50sols');
        if (!is_array($data) || ($data['type'] ?? null) !== 'service_account'
            || !is_string($data['project_id'] ?? null)
            || !preg_match('/^[a-z][a-z0-9-]{4,99}$/D', $data['project_id'])
            || ($expected !== '' && $data['project_id'] !== $expected)
            || !is_string($data['client_email'] ?? null)
            || $data['client_email'] !== ('firebase-adminsdk-fbsvc@'.$data['project_id'].'.iam.gserviceaccount.com')
                && !preg_match('/^[a-zA-Z0-9._-]+@'.preg_quote($data['project_id'], '/').'\.iam\.gserviceaccount\.com$/D', (string)($data['client_email'] ?? ''))
            || !is_string($data['private_key'] ?? null)
            || openssl_pkey_get_private((string)($data['private_key'] ?? '')) === false) {
            throw ValidationException::withMessages(['service_account'=>'Invalid service account, private key, or Firebase project. The project must match School PDF.']);
        }

        // Store only required fields; never store the original upload or show credentials.
        $credential = json_encode([
            'project_id'=>$data['project_id'],
            'client_email'=>$data['client_email'],
            'private_key'=>$data['private_key'],
        ], JSON_THROW_ON_ERROR);
        try {
            // Validate OAuth before replacing a known-good credential.
            $sender->verifyServiceAccount($credential);
        } catch (Throwable $e) {
            throw ValidationException::withMessages(['service_account'=>'Firebase authentication failed. Verify this account has an active private key and that the server can reach Google OAuth.']);
        } finally {
            unset($data);
        }
        FirebaseCredential::query()->updateOrCreate(['id'=>1], [
            'project_id'=>json_decode($credential, true, 8, JSON_THROW_ON_ERROR)['project_id'],
            'service_account'=>$credential,
            'last_verified_at'=>now(),
            'updated_by'=>auth()->id(),
        ]);
        unset($credential);
        return redirect()->route('admin.firebase.index')->with('status','Firebase account saved encrypted and Google OAuth authentication verified. You can now send a test campaign.');
    }

    public function verify(FcmSender $sender)
    {
        $settings = FirebaseCredential::query()->find(1);
        if (!$settings) return back()->withErrors(['firebase'=>'Upload a Firebase service-account JSON first.']);
        try {
            $sender->verifyServiceAccount($settings->service_account);
        } catch (Throwable $e) {
            return back()->withErrors(['firebase'=>'Firebase OAuth authentication failed. Re-upload a valid account or check the server connection.']);
        }
        $settings->update(['last_verified_at'=>now()]);
        return back()->with('status','Google OAuth authentication succeeded. Delivery to devices requires a separate FCM test.');
    }

    public function remove()
    {
        FirebaseCredential::query()->whereKey(1)->delete();
        return back()->with('status','Dashboard Firebase credentials removed. Any legacy server configuration remains unchanged.');
    }
}
