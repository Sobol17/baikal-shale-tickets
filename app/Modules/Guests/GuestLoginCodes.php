<?php

namespace App\Modules\Guests;

use Illuminate\Session\Store;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class GuestLoginCodes
{
    private const VALID_MINUTES = 10;

    public function send(Store $session, string $email): void
    {
        $key = 'guest-code:'.hash('sha256', $email);
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['email' => 'Подождите перед повторным запросом.']);
        }
        RateLimiter::hit($key, 600);
        $code = (string) random_int(100000, 999999);
        // The challenge is bound to the browser that requested the email.
        $session->put('guest_challenge', ['email' => $email, 'hash' => Hash::make($code), 'until' => now()->addMinutes(self::VALID_MINUTES)->timestamp, 'attempts' => 0]);
        Mail::send(
            ['html' => 'emails.guest-login-code', 'text' => 'emails.guest-login-code-text'],
            ['code' => $code, 'minutes' => self::VALID_MINUTES],
            fn ($message) => $message->to($email)->subject('Код для входа в Байкал Шале'),
        );
    }

    public function verify(Store $session, string $code): void
    {
        $challenge = $session->get('guest_challenge');
        if (! $challenge || $challenge['until'] <= now()->timestamp || $challenge['attempts'] >= 5 || ! Hash::check((string) $code, $challenge['hash'])) {
            if ($challenge) {
                $session->increment('guest_challenge.attempts');
            }
            throw ValidationException::withMessages(['code' => 'Код неверен или истёк. Можно запросить новый.']);
        }
        $session->forget('guest_challenge');
        $session->regenerate(true);
        $session->put('guest_email', $challenge['email']);

    }
}
