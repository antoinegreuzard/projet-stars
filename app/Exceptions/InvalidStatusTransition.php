<?php

namespace App\Exceptions;

use App\Enums\StarStatus;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InvalidStatusTransition extends DomainException
{
    public function __construct(StarStatus $from, StarStatus $to)
    {
        parent::__construct("A profile cannot go from {$from->value} to {$to->value}.");
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return $request->is('api/*')
            ? response()->json(['message' => $this->getMessage()], Response::HTTP_CONFLICT)
            : back()->withErrors(['status' => __('This profile can no longer move to that status.')]);
    }
}
