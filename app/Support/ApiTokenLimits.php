<?php

namespace App\Support;

final class ApiTokenLimits
{
    public const int MAX_ACTIVE = 25;

    public const int REVOCATIONS_PER_MINUTE_PER_USER = 10;

    public const int REVOCATIONS_PER_MINUTE_PER_IP = 30;
}
