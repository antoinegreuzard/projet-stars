<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Star;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

#[OA\Tag(name: 'Stars', description: 'Star endpoints')]
class StarController extends Controller
{
    #[OA\Get(
        path: '/api/stars',
        summary: 'List all stars',
        tags: ['Stars'],
        responses: [
            new OA\Response(response: 200, description: 'List of stars', content: new OA\JsonContent(
                type: 'array',
                items: new OA\Items(ref: '#/components/schemas/Star')
            )),
        ]
    )]
    public function index(): JsonResponse
    {
        $stars = Star::all();
        return response()->json($stars);
    }

    #[OA\Post(
        path: '/api/stars',
        summary: 'Create a star',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['name', 'first_name'],
                    properties: [
                        new OA\Property(property: 'name', type: 'string', maxLength: 255),
                        new OA\Property(property: 'first_name', type: 'string', maxLength: 255),
                        new OA\Property(property: 'image', type: 'string', format: 'binary'),
                        new OA\Property(property: 'description', type: 'string'),
                    ]
                )
            )
        ),
        tags: ['Stars'],
        responses: [
            new OA\Response(response: 201, description: 'Star created', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'image' => 'nullable|image|max:1024',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('stars', 'public');
            $validated['image'] = asset('storage/' . $path);
        }

        $star = Star::create($validated);

        return response()->json($star, 201);
    }

    #[OA\Get(
        path: '/api/stars/{id}',
        summary: 'Get a star',
        tags: ['Stars'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'The star', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 404, description: 'Star not found'),
        ]
    )]
    public function show($id): JsonResponse
    {
        $star = Star::find($id);

        if (!$star) {
            return response()->json(['message' => 'Star not found'], 404);
        }

        return response()->json($star);
    }

    #[OA\Put(
        path: '/api/stars/{id}',
        summary: 'Update a star',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    properties: [
                        new OA\Property(property: 'name', type: 'string', maxLength: 255),
                        new OA\Property(property: 'first_name', type: 'string', maxLength: 255),
                        new OA\Property(property: 'description', type: 'string'),
                    ]
                )
            )
        ),
        tags: ['Stars'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Star updated', content: new OA\JsonContent(ref: '#/components/schemas/Star')),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Star not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(Request $request, Star $star): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'image' => 'nullable|image|max:1024',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('stars', 'public');
            $validated['image'] = asset('storage/' . $path);
        }

        $star->update($validated);

        return response()->json($star);
    }

    #[OA\Delete(
        path: '/api/stars/{id}',
        summary: 'Delete a star',
        security: [['sanctum' => []]],
        tags: ['Stars'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Star deleted'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Star not found'),
        ]
    )]
    public function destroy(Star $star): JsonResponse
    {
        $star->delete();

        return response()->json(null, ResponseAlias::HTTP_NO_CONTENT);
    }
}
