<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ACCOUNT_ATTEMPTS = 5;

    private const MAX_IP_ATTEMPTS = 10;

    private const DECAY_SECONDS = 300;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     * Enforces per-account and per-IP rate limiting, active-account checks, and neutral error messages.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            $this->hitRateLimiters();

            activity('auth')
                ->event('login_failed')
                ->withProperties(['email' => Str::lower($this->string('email')->toString())])
                ->log('Échec de connexion');

            $this->throwNeutralFailure();
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $this->hitRateLimiters();

            activity('auth')
                ->performedOn($user)
                ->event('login_failed')
                ->withProperties(['email' => $user->email, 'raison' => 'compte_desactive'])
                ->log('Tentative de connexion refusée sur un compte désactivé');

            $this->throwNeutralFailure();
        }

        $this->clearRateLimiters();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        activity('auth')
            ->causedBy($user)
            ->performedOn($user)
            ->event('login')
            ->log('Connexion réussie');
    }

    /**
     * Ensure neither the account key nor the IP key is rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        $accountLimited = RateLimiter::tooManyAttempts($this->accountThrottleKey(), self::MAX_ACCOUNT_ATTEMPTS);
        $ipLimited = RateLimiter::tooManyAttempts($this->ipThrottleKey(), self::MAX_IP_ATTEMPTS);

        if (! $accountLimited && ! $ipLimited) {
            return;
        }

        event(new Lockout($this));

        $seconds = max(
            $accountLimited ? RateLimiter::availableIn($this->accountThrottleKey()) : 0,
            $ipLimited ? RateLimiter::availableIn($this->ipThrottleKey()) : 0,
        );

        throw ValidationException::withMessages([
            'email' => "Trop de tentatives de connexion. Veuillez réessayer dans {$seconds} secondes.",
        ]);
    }

    /**
     * Get the per-account rate limiting throttle key.
     */
    public function accountThrottleKey(): string
    {
        return 'login:account:'.Str::transliterate(Str::lower($this->string('email')->toString()));
    }

    /**
     * Get the per-IP rate limiting throttle key.
     */
    public function ipThrottleKey(): string
    {
        return 'login:ip:'.(string) $this->ip();
    }

    private function hitRateLimiters(): void
    {
        RateLimiter::hit($this->accountThrottleKey(), self::DECAY_SECONDS);
        RateLimiter::hit($this->ipThrottleKey(), self::DECAY_SECONDS);
    }

    private function clearRateLimiters(): void
    {
        RateLimiter::clear($this->accountThrottleKey());
        RateLimiter::clear($this->ipThrottleKey());
    }

    /**
     * @throws ValidationException
     */
    private function throwNeutralFailure(): never
    {
        throw ValidationException::withMessages([
            'email' => 'Identifiants invalides ou accès indisponible.',
        ]);
    }
}
