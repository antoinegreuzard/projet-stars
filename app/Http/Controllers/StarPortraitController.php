<?php

namespace App\Http\Controllers;

use App\Models\Star;
use App\Support\ReducedPortrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StarPortraitController extends Controller
{
    public function __invoke(Request $request, Star $star, ReducedPortrait $reduced): StreamedResponse
    {
        Gate::authorize('view', $star);

        $image = $star->image;
        if ($image === null || Str::isUrl($image)) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($image)) {
            abort(404);
        }

        $image = $reduced->path($image, $request->integer('width'));
        $response = $disk->response($image);
        // The browser keeps the file but asks each time, so that the policy is checked again. A new portrait has a new path.
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->setEtag(hash('sha256', $image));
        $response->isNotModified($request);

        return $response;
    }
}
