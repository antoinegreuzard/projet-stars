<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\RedirectResponse;

/**
 * The page that the decision was made on is out of date.
 */
class StarChanged extends DomainException
{
    public function render(): RedirectResponse
    {
        return back()->withErrors(['status' => __('This profile has changed since you opened it. Check it, then try again.')]);
    }
}
