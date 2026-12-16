<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PublicPracticeIdentity
{
    public static function enabled(): bool
    {
        return (bool)DB::table('public_practice_settings')->where('id',1)->value('enabled');
    }
    private static function digest(string $value): string
    {
        return hash_hmac('sha256',$value,(string)config('app.key'));
    }
    public static function emailHash(string $email): string
    {
        return self::digest('practice-email:'.mb_strtolower(trim($email)));
    }
    private static function deviceHash(string $device): string
    {
        return self::digest('practice-device:'.$device);
    }
    private static function invalid(): never
    {
        throw ValidationException::withMessages(['code'=>'Invalid or expired code. Request a new code.']);
    }
    public function current(Request $request): object
    {
        $token=$request->bearerToken();
        $device=$request->header('X-Practice-Device');
        abort_unless(is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)&&
            is_string($device)&&Str::isUuid($device),401);
        $student=DB::table('public_practice_students')->where('token_hash',hash('sha256',$token))
            ->where('device_hash',self::deviceHash($device))->where('session_expires_at','>',now())->first();
        abort_unless($student,401,'SESSION_REPLACED_OR_EXPIRED');
        return $student;
    }
    /**
     * An email is a label, not authentication. A random installation credential
     * scopes unverified profiles, and never grants access to legacy verified accounts.
     */
    public function deviceProfile(Request $request, bool $changing=false): array
    {
        abort_unless(self::enabled(),503,'Practice unavailable');
        $data=$request->validate(['email'=>'required|email:rfc|max:254','device'=>'required|uuid']);
        $email=mb_strtolower(trim($data['email']));
        if(!preg_match('/^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/u',$email))throw ValidationException::withMessages(['email'=>'Enter a valid email address.']);
        $device=$data['device'];
        abort_unless(preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/Di',$device),422,'Invalid installation credential.');
        abort_unless(hash_equals($device,(string)$request->header('X-Practice-Device')),422);
        $deviceHash=self::deviceHash($device);
        $emailHash=self::emailHash($email);
        $profileHash=self::digest('practice-device-profile:'.$deviceHash.':'.$emailHash);
        $token=bin2hex(random_bytes(32));
        $student=$changing?$this->current($request):null;
        $id=DB::transaction(function()use($student,$profileHash,$emailHash,$email,$deviceHash,$token){
            $existing=DB::table('public_practice_students')->where('email_hash',$profileHash)->lockForUpdate()->first();
            if($existing && ($existing->verified_at!==null || !hash_equals((string)$existing->device_hash,$deviceHash)))abort(409,'Profile unavailable.');
            if($student){
                $locked=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
                abort_unless($locked && hash_equals((string)$locked->token_hash,(string)$student->token_hash),401);
                abort_if($existing && (int)$existing->id!==(int)$student->id,409,'Profile already exists on this installation.');
            }
            $fields=['email_hash'=>$profileHash,'claimed_email_hash'=>$emailHash,
                'email_encrypted'=>Crypt::encryptString($email),'device_hash'=>$deviceHash,
                'token_hash'=>hash('sha256',$token),'verified_at'=>null,
                'session_expires_at'=>now()->addDays(180),'updated_at'=>now()];
            $id=$student?->id??$existing?->id;
            if($id)DB::table('public_practice_students')->where('id',$id)->update($fields);
            else $id=DB::table('public_practice_students')->insertGetId($fields+['created_at'=>now()]);
            return $id;
        },3);
        return ['student_id'=>$id,'token'=>$token,'email'=>$email,'email_verified'=>false];
    }
    public function requestCode(Request $request, ?object $student=null): array
    {
        abort_unless(self::enabled(),503,'Practice unavailable');
        $data=$request->validate(['email'=>'required|email:rfc|max:254','device'=>'required|uuid']);
        $email=mb_strtolower(trim($data['email']));
        $emailHash=self::emailHash($email);
        $limit='practice-otp:'.$emailHash;
        if(RateLimiter::tooManyAttempts($limit,3)) abort(429,'Try again later.');
        RateLimiter::hit($limit,900);
        // In production a log/array transport is not delivery; it would also leak codes.
        abort_if(app()->isProduction()&&in_array(config('mail.default'),['log','array'],true),503,'Email unavailable.');
        $id=bin2hex(random_bytes(16));$code=(string)random_int(100000,999999);
        DB::table('public_practice_email_challenges')->where('expires_at','<=',now())->delete();
        DB::table('public_practice_email_challenges')->insert([
            'id'=>$id,'email_hash'=>$emailHash,'email_encrypted'=>Crypt::encryptString($email),
            'device_hash'=>self::deviceHash($data['device']),'code_hash'=>self::digest('practice-otp:'.$id.':'.$code),
            'student_id'=>$student?->id,'expires_at'=>now()->addMinutes(10),
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        try {
            Mail::raw("School PDF — verification code: ".$code."\nExpires in 10 minutes. Do not share this code.",
                fn($message)=>$message->to($email)->subject('School PDF — verification'));
        } catch (\Throwable $e) {
            DB::table('public_practice_email_challenges')->where('id',$id)->delete();
            // Do not log recipient or code.
            abort(503,'Email unavailable. Try again later.');
        }
        return ['challenge'=>$id,'expires_in'=>600];
    }
    public function verify(Request $request, ?object $student=null): array
    {
        abort_unless(self::enabled(),503,'Practice unavailable');
        $data=$request->validate(['challenge'=>'required|regex:/^[a-f0-9]{32}$/D','code'=>'required|digits:6','device'=>'required|uuid']);
        $device=self::deviceHash($data['device']);
        $token=bin2hex(random_bytes(32));
        $result=DB::transaction(function()use($data,$device,$student,$token){
            $challenge=DB::table('public_practice_email_challenges')->where('id',$data['challenge'])->lockForUpdate()->first();
            if(!$challenge || $challenge->device_hash!==$device ||
                (string)$challenge->student_id!==(string)($student?->id) ||
                $challenge->attempts>=5 || now()->greaterThanOrEqualTo($challenge->expires_at))return null;
            if(!hash_equals($challenge->code_hash,self::digest('practice-otp:'.$challenge->id.':'.$data['code']))) {
                DB::table('public_practice_email_challenges')->where('id',$challenge->id)->increment('attempts');
                return null;
            }
            $existing=DB::table('public_practice_students')->where('email_hash',$challenge->email_hash)->lockForUpdate()->first();
            if($student && $existing && (int)$existing->id!==(int)$student->id)return null;
            $id=$student?->id??$existing?->id;
            $fields=['email_hash'=>$challenge->email_hash,'email_encrypted'=>$challenge->email_encrypted,
                'token_hash'=>hash('sha256',$token),'device_hash'=>$device,'verified_at'=>now(),'claimed_email_hash'=>null,
                'session_expires_at'=>now()->addDays(180),'updated_at'=>now()];
            if($student){
                $current=DB::table('public_practice_students')->where('id',$student->id)->lockForUpdate()->first();
                if(!$current || !hash_equals((string)$current->token_hash,(string)$student->token_hash))return null;
            }
            if($id)DB::table('public_practice_students')->where('id',$id)->update($fields);
            else $id=DB::table('public_practice_students')->insertGetId($fields+['created_at'=>now()]);
            DB::table('public_practice_email_challenges')->where('email_hash',$challenge->email_hash)->delete();
            return ['student_id'=>$id,'token'=>$token,'email'=>Crypt::decryptString($challenge->email_encrypted)];
        },3);
        if(!$result)self::invalid();
        return $result;
    }
}
