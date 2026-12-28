<?php

namespace App\Enums;

enum SecondFactorResult
{
    case Accepted;
    case Refused;
    /** Too many wrong codes: this one was not checked. */
    case Blocked;
}
