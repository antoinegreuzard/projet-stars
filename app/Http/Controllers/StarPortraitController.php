<?php

namespace App\Http\Controllers;

use App\Models\Star;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StarPortraitController extends Controller
{
    public function __invoke(Star $star): StreamedResponse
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

        $response = $disk->response($image);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
