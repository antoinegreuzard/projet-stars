<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Stars\CreateStar;
use App\Actions\Stars\DeleteStar;
use App\Actions\Stars\UpdateStar;
use App\Http\Controllers\Controller;
use App\Http\Requests\Stars\ListStarsRequest;
use App\Http\Requests\Stars\SaveStarRequest;
use App\Http\Resources\StarResource;
use App\Models\Star;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use OpenApi\Attributes as OA;

#[OA\Info(version: '1.0.0', description: 'Browse and manage star profiles.', title: 'Projet Stars API')]
#[OA\Server(url: '/')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer')]
#[OA\Schema(
    schema: 'StarInput',
    required: ['first_name', 'name', 'category'],
    properties: [
        new OA\Property(property: 'first_name', type: 'string', maxLength: 255),
        new OA\Property(property: 'name', type: 'string', maxLength: 255),
        new OA\Property(property: 'category', type: 'string', enum: ['film', 'music', 'sport', 'stage', 'television', 'other']),
        new OA\Property(property: 'description', description: 'Biography in English', type: 'string', maxLength: 5000, nullable: true),
        new OA\Property(property: 'description_fr', description: 'Biography in French. An update without this field keeps it.', type: 'string', maxLength: 5000, nullable: true),
        new OA\Property(
            property: 'image',
            description: 'JPEG, PNG, WebP, GIF or BMP. 2 MB, 4,096 px per side and 12 megapixels at most',
            type: 'string',
            format: 'binary',
            nullable: true,
        ),
    ],
    type: 'object'
)]
class StarController extends Controller
{
    #[OA\Get(
        path: '/api/v1/stars',
        summary: 'List published profiles',
        tags: ['Stars'],
        parameters: [
            new OA\QueryParameter(
                name: 'search',
                description: 'Words of the name or of a biography, in English or in French. All of them must match. The profiles whose name matches every word come first.',
                schema: new OA\Schema(type: 'string', maxLength: 100),
            ),
            new OA\QueryParameter(name: 'category', schema: new OA\Schema(type: 'string')),
            new OA\QueryParameter(name: 'sort', schema: new OA\Schema(type: 'string', enum: ['name', 'newest'])),
            new OA\QueryParameter(name: 'per_page', schema: new OA\Schema(type: 'integer', maximum: 50, minimum: 1)),
            new OA\QueryParameter(name: 'page', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'A page of profiles', content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Star')),
                    new OA\Property(property: 'links', type: 'object'),
                    new OA\Property(property: 'meta', type: 'object'),
                ]
            )),
            new OA\Response(response: 422, description: 'Invalid filter'),
        ]
    )]
    public function index(ListStarsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->toFilters();

        return StarResource::collection(
            Star::query()->published()->filter($filters)->paginate($filters->perPage)->withQueryString()
        );
    }

    #[OA\Get(
        path: '/api/v1/stars/{slug}',
        summary: 'Get a profile',
        tags: ['Stars'],
        parameters: [new OA\PathParameter(name: 'slug', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'The profile', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 404, description: 'Not found or not visible'),
        ]
    )]
    public function show(Star $star): StarResource
    {
        Gate::authorize('view', $star);

        return new StarResource($star);
    }

    #[OA\Post(
        path: '/api/v1/stars',
        summary: 'Create a draft',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(ref: '#/components/schemas/StarInput')
        )),
        tags: ['Stars'],
        responses: [
            new OA\Response(response: 201, description: 'Draft created', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Invalid data'),
            new OA\Response(response: 429, description: 'Too many changes: the limits per account and per IP address are shared with the dashboard'),
        ]
    )]
    public function store(SaveStarRequest $request, #[CurrentUser] User $user, CreateStar $create): JsonResponse
    {
        Gate::authorize('create', Star::class);

        return (new StarResource($create($user, $request->toData())))->response()->setStatusCode(201);
    }

    #[OA\Put(
        path: '/api/v1/stars/{slug}',
        description: 'To send a portrait, use POST with multipart/form-data and a _method=PUT field.',
        summary: 'Replace the content of a profile',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(content: new OA\JsonContent(ref: '#/components/schemas/StarInput')),
        tags: ['Stars'],
        parameters: [new OA\PathParameter(name: 'slug', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: 'Profile saved', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Not allowed'),
            new OA\Response(response: 422, description: 'Invalid data'),
            new OA\Response(response: 429, description: 'Too many changes: the limits per account and per IP address are shared with the dashboard'),
        ]
    )]
    public function update(
        SaveStarRequest $request,
        Star $star,
        #[CurrentUser] User $user,
        UpdateStar $update,
    ): StarResource {
        return new StarResource($update($user, $star, $request->toData()));
    }

    #[OA\Delete(
        path: '/api/v1/stars/{slug}',
        summary: 'Delete a profile',
        security: [['sanctum' => []]],
        tags: ['Stars'],
        parameters: [new OA\PathParameter(name: 'slug', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 204, description: 'Deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 403, description: 'Not allowed'),
            new OA\Response(response: 429, description: 'Too many changes: the limits per account and per IP address are shared with the dashboard'),
        ]
    )]
    public function destroy(Star $star, #[CurrentUser] User $user, DeleteStar $delete): Response
    {
        $delete($user, $star);

        return response()->noContent();
    }
}
