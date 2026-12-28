<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Stars\ChangeStarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ChangeStarStatusRequest;
use App\Http\Resources\StarResource;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use OpenApi\Attributes as OA;

class StarStatusController extends Controller
{
    #[OA\Patch(
        path: '/api/v1/stars/{slug}/status',
        description: 'Any change cancels the publication that an editor may have planned on the site.',
        summary: 'Submit, publish or unpublish a profile',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['draft', 'in_review', 'published']),
            new OA\Property(property: 'comment', description: 'Why the profile returns to draft. Refused with another status.', type: 'string', maxLength: 2000, nullable: true),
        ])),
        tags: ['Stars'],
        parameters: [new OA\PathParameter(name: 'slug', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Status changed', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 403, description: 'Not allowed'),
            new OA\Response(response: 409, description: 'The workflow does not allow this change'),
            new OA\Response(response: 422, description: 'Invalid status or comment'),
            new OA\Response(response: 429, description: 'Too many changes: the limits per account and per IP address are shared with the dashboard'),
        ]
    )]
    public function __invoke(
        ChangeStarStatusRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        ChangeStarStatus $changeStatus,
    ): StarResource {
        return new StarResource($changeStatus($user, $star, $request->status(), $request->comment()));
    }
}
