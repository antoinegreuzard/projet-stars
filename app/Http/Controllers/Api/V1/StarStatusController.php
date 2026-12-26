<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Stars\ChangeStarStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ChangeStarStatusRequest;
use App\Http\Resources\StarResource;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

class StarStatusController extends Controller
{
    #[OA\Patch(
        path: '/api/v1/stars/{slug}/status',
        summary: 'Submit, publish or unpublish a profile',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(properties: [
            new OA\Property(property: 'status', type: 'string', enum: ['draft', 'in_review', 'published']),
        ])),
        tags: ['Stars'],
        parameters: [new OA\PathParameter(name: 'slug', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Status changed', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 403, description: 'Not allowed'),
            new OA\Response(response: 409, description: 'The workflow does not allow this change'),
        ]
    )]
    public function __invoke(
        ChangeStarStatusRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        ChangeStarStatus $changeStatus,
    ): StarResource {
        Gate::authorize('changeStatus', [$star, $request->status()]);

        return new StarResource($changeStatus($user, $star, $request->status()));
    }
}
