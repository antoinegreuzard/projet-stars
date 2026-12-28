<?php

namespace App\Models;

use App\Enums\Language;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property UserRole $role
 * @property Language|null $locale
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $activated_at
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    private const int VERIFICATION_EMAIL_COOLDOWN_SECONDS = 3600;

    // The role is left out on purpose: it never comes from a request.
    protected $fillable = [
        'name',
        'email',
        'password',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => UserRole::Contributor->value,
        'locale' => null,
    ];

    protected static function booted(): void
    {
        static::deleting(fn (User $user) => $user->tokens()->delete());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'activated_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'locale' => Language::class,
        ];
    }

    /**
     * @return HasMany<Star, $this>
     */
    public function stars(): HasMany
    {
        return $this->hasMany(Star::class);
    }

    /**
     * The language of the emails.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale?->value;
    }

    public function isEditor(): bool
    {
        return $this->role === UserRole::Editor;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (RateLimiter::increment($this->verificationEmailKey(), self::VERIFICATION_EMAIL_COOLDOWN_SECONDS) > 1) {
            return;
        }

        $this->notify(new VerifyEmail);
    }

    /**
     * Seconds to wait before another confirmation link can be sent to this address.
     */
    public function verificationEmailAvailableIn(): int
    {
        return RateLimiter::tooManyAttempts($this->verificationEmailKey(), 1)
            ? RateLimiter::availableIn($this->verificationEmailKey())
            : 0;
    }

    /**
     * A new account confirms its address before its first sign-in. Changing the address later does not lock it out.
     */
    public function canSignIn(): bool
    {
        return $this->hasVerifiedEmail() || $this->activated_at !== null;
    }

    private function verificationEmailKey(): string
    {
        return 'email-verification:'.hash('sha256', Str::lower(trim($this->email)));
    }
}
