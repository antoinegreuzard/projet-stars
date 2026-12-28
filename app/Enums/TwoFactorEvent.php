<?php

namespace App\Enums;

/**
 * What the owner of an account is told by email.
 */
enum TwoFactorEvent
{
    case TurnedOn;
    case Replaced;
    case TurnedOff;
    case Reset;
    case Blocked;

    public function subject(): string
    {
        return match ($this) {
            self::TurnedOn => __('Two-factor authentication is on'),
            self::Replaced => __('Your authenticator app was replaced'),
            self::TurnedOff => __('Two-factor authentication is off'),
            self::Reset => __('Two-factor authentication was reset'),
            self::Blocked => __('Wrong codes entered on your account'),
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::TurnedOn => __('Signing in to your account now takes your password and a code from your app.'),
            self::Replaced => __('The codes of the old app and the old recovery codes no longer work.'),
            self::TurnedOff => __('Your password is now enough to sign in to your account.'),
            self::Reset => __('The administrator reset it. Another email gives you a link to choose a new password.'),
            self::Blocked => __('Someone who knows your password entered several wrong codes. No code is accepted for 15 minutes.'),
        };
    }
}
