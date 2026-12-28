<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;

/**
 * What a session remembers of two-factor authentication. Sessions are stored in clear, so what is secret is encrypted.
 */
final readonly class TwoFactorSession
{
    public const string PASSED = 'two_factor.passed';

    private const string SIGN_IN = 'two_factor.sign_in';

    private const string SETUP = 'two_factor.setup';

    private const string RECOVERY_CODES = 'two_factor.recovery_codes';

    private const int LIFETIME_IN_MINUTES = 10;

    public function __construct(private Session $session, private Encrypter $encrypter) {}

    /**
     * The password was correct, the code is still to come.
     */
    public function startSignIn(User $user, bool $remember): void
    {
        $this->session->put(self::SIGN_IN, [
            'user' => $user->id,
            'account' => $this->fingerprint($user),
            'remember' => $remember,
            'expires' => $this->expiry(),
        ]);
    }

    public function signInUser(): ?User
    {
        $id = $this->session->get(self::SIGN_IN.'.user');
        $user = is_int($id) && $this->isCurrent(self::SIGN_IN) ? User::query()->find($id) : null;

        // The account may have been reset, its app replaced, or its password changed because someone else knew it.
        return $user !== null
            && $user->hasTwoFactor()
            && $this->session->get(self::SIGN_IN.'.account') === $this->fingerprint($user) ? $user : null;
    }

    private function fingerprint(User $user): string
    {
        return hash('sha256', $user->password.'|'.$user->two_factor_confirmed_at?->getTimestamp());
    }

    public function signInIsRemembered(): bool
    {
        return $this->session->get(self::SIGN_IN.'.remember') === true;
    }

    /**
     * This session gave a code for the current app of the account.
     */
    public function pass(User $user): void
    {
        $this->session->forget(self::SIGN_IN);
        $this->session->put(self::PASSED, $user->two_factor_confirmed_at?->getTimestamp());
    }

    public function hasPassed(User $user): bool
    {
        return $this->session->get(self::PASSED) === $user->two_factor_confirmed_at?->getTimestamp();
    }

    public function startSetup(string $key): void
    {
        $this->session->put(self::SETUP, ['key' => $this->encrypter->encrypt($key), 'expires' => $this->expiry()]);
    }

    public function setupKey(): ?string
    {
        return $this->isCurrent(self::SETUP) ? $this->decryptString($this->session->get(self::SETUP.'.key')) : null;
    }

    public function endSetup(): void
    {
        $this->session->forget(self::SETUP);
    }

    /**
     * For the next page only.
     *
     * @param  list<string>  $codes
     */
    public function showRecoveryCodes(array $codes): void
    {
        $this->session->flash(self::RECOVERY_CODES, $this->encrypter->encrypt(implode(' ', $codes)));
    }

    /**
     * @return list<string>
     */
    public function recoveryCodes(): array
    {
        $codes = $this->decryptString($this->session->get(self::RECOVERY_CODES));

        return $codes === null ? [] : explode(' ', $codes);
    }

    private function decryptString(mixed $value): ?string
    {
        $text = is_string($value) ? $this->encrypter->decrypt($value) : null;

        return is_string($text) ? $text : null;
    }

    private function expiry(): int
    {
        return now()->addMinutes(self::LIFETIME_IN_MINUTES)->getTimestamp();
    }

    private function isCurrent(string $key): bool
    {
        return $this->session->get($key.'.expires') > now()->getTimestamp();
    }
}
