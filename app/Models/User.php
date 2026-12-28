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
 * @property string|null $remember_token
 * @property UserRole $role
 * @property Language|null $locale
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $activated_at
 * @property string|null $two_factor_secret
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property list<string>|null $two_factor_recovery_codes
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use Notifiable;

    private const int VERIFICATION_EMAIL_COOLDOWN_SECONDS = 3600;

    private const array NO_TWO_FACTOR = [
        'two_factor_secret' => null,
        'two_factor_confirmed_at' => null,
        'two_factor_last_step' => null,
        'two_factor_recovery_codes' => null,
    ];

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
        'two_factor_secret',
        'two_factor_confirmed_at',
        'two_factor_last_step',
        'two_factor_recovery_codes',
    ];

    protected $attributes = [
        'role' => UserRole::Contributor->value,
        'locale' => null,
        ...self::NO_TWO_FACTOR,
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
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'two_factor_recovery_codes' => 'array',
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

    /**
     * Whether this person has the rights of an editor. The role alone is not enough: a stolen password must not be
     * enough to publish.
     */
    public function isEditor(): bool
    {
        return $this->hasEditorRole() && $this->canUseEditorRole();
    }

    public function hasEditorRole(): bool
    {
        return $this->role === UserRole::Editor;
    }

    /**
     * The accounts of the demo are shared, and those of a development installation have a public password.
     */
    public function canUseEditorRole(): bool
    {
        return $this->hasTwoFactor()
            || config()->boolean('demo.enabled')
            || (! app()->isProduction() && in_array($this->email, config()->array('demo.accounts'), true));
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null;
    }

    public function recoveryCodesLeft(): int
    {
        return count($this->two_factor_recovery_codes ?? []);
    }

    /**
     * Without saving it.
     */
    public function clearTwoFactor(): static
    {
        return $this->forceFill(self::NO_TWO_FACTOR);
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
