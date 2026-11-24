<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpMail;

class OtpService
{
    const TTL = 300;

    /**
     * Request an OTP for a contact (email or phone) and purpose.
     *
     * @param  string  $contact  email address or phone number
     * @param  string  $purpose  login|register|verify|reset
     * @return array{code: string, sent: bool, provider: string}
     */
    public function request(string $contact, string $purpose = 'login'): array
    {
        $config = config('otp');
        $provider = $config['provider'];
        $dev = (bool) $config['dev'];
        $devCode = $config['dev_code'];
        $ttl = (int) $config['ttl'];

        // Rate limit per contact.
        $key = "otp:ratelimit:{$contact}";
        $attempts = (int) Cache::get($key, 0);
        $max = (int) ($config['rate_limit']['max'] ?? 5);
        $every = (int) ($config['rate_limit']['every'] ?? 60);
        if ($attempts >= $max) {
            throw new \Exception('Too many OTP requests. Try again later.');
        }
        $cacheKey = $attempts === 0 ? $key : $key;
        Cache::put($key, $attempts + 1, $every);

        $code = $dev ? $devCode : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $storeKey = "otp:{$purpose}:{$contact}";
        Cache::put($storeKey, [
            'code' => $code,
            'contact' => $contact,
            'purpose' => $purpose,
            'created_at' => now()->toIso8601String(),
        ], $ttl);

        $sent = $this->send($contact, $code, $purpose, $provider, $config);

        if ($dev) {
            Log::info("[OTP dev] contact={$contact} purpose={$purpose} code={$code}");
        }

        return [
            'code' => $dev ? $code : null, // never expose real code in non-dev
            'sent' => $sent,
            'provider' => $provider,
        ];
    }

    /**
     * Verify an OTP code for a contact and purpose. Consumes the code on success.
     *
     * @return array{valid: bool, user?: \App\Models\User|null}
     */
    public function verify(string $contact, string $code, string $purpose = 'login'): array
    {
        $storeKey = "otp:{$purpose}:{$contact}";
        $stored = Cache::get($storeKey);

        if (!$stored || !is_array($stored)) {
            return ['valid' => false];
        }

        $config = config('otp');
        $dev = (bool) $config['dev'];
        $devCode = $config['dev_code'];

        $expected = $dev ? $devCode : $stored['code'] ?? null;
        if ($expected === null || $code !== $expected) {
            return ['valid' => false];
        }

        Cache::forget($storeKey);

        $user = null;
        if ($purpose === 'login' || $purpose === 'register') {
            $user = \App\Models\User::where('email', $contact)
                ->orWhere('phone', $contact)
                ->first();
        }

        return ['valid' => true, 'user' => $user];
    }

    /**
     * Send the OTP through the configured provider.
     */
    private function send(string $contact, string $code, string $purpose, string $provider, array $config): bool
    {
        try {
            match ($provider) {
                'twilio' => $this->sendTwilio($contact, $code, $config),
                'sendgrid' => $this->sendSendgrid($contact, $code, $purpose, $config),
                default => null, // dev: nothing sent
            };
            return true;
        } catch (\Throwable $e) {
            Log::warning('OTP send failed: ' . $e->getMessage());
            return false;
        }
    }

    private function sendTwilio(string $contact, string $code, array $config): void
    {
        $sid = $config['twilio']['sid'] ?? null;
        $token = $config['twilio']['token'] ?? null;
        $from = $config['twilio']['from'] ?? null;
        if (!$sid || !$token || !$from) {
            throw new \Exception('Twilio credentials not configured.');
        }
        $http = new \GuzzleHttp\Client();
        $http->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
            'auth' => [$sid, $token],
            'form_params' => [
                'From' => $from,
                'To' => $contact,
                'Body' => "Your EverythingNeed verification code is {$code}.",
            ],
        ]);
    }

    private function sendSendgrid(string $contact, string $code, string $purpose, array $config): void
    {
        $key = $config['sendgrid']['key'] ?? null;
        $from = $config['sendgrid']['from'] ?? 'hello@everythingneed.com';
        $fromName = $config['sendgrid']['from_name'] ?? 'EverythingNeed';
        if (!$key) {
            throw new \Exception('SendGrid key not configured.');
        }
        $http = new \GuzzleHttp\Client();
        $http->post('https://api.sendgrid.com/v3/mail/send', [
            'headers' => [
                'Authorization' => "Bearer {$key}",
                'Content-Type' => 'application/json',
            ],
            'json' => [
                'personalizations' => [[
                    'to' => [['email' => $contact]],
                    'dynamic_template_data' => ['code' => $code, 'purpose' => $purpose],
                ]],
                'from' => ['email' => $from, 'name' => $fromName],
                'subject' => 'Your EverythingNeed verification code',
            ],
        ]);
    }
}
