<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Star;
use App\Models\StarActivity;
use App\Support\StarHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StarHistoryController extends Controller
{
    public function index(Request $request, Star $star, StarHistory $history): JsonResponse
    {
        Gate::authorize('manage', $star);
        $request->validate(['before' => ['required', 'integer']]);

        ['entries' => $entries, 'hasOlder' => $hasOlder] = $history->page($star, $request->integer('before'));

        return response()->json(['data' => $entries, 'has_older' => $hasOlder]);
    }

    /**
     * The texts that an edit replaced and wrote.
     */
    public function show(Star $star, StarActivity $activity): JsonResponse
    {
        Gate::authorize('manage', $star);
        abort_if($activity->field_changes === null, 404);

        return response()->json(['data' => $activity->field_changes]);
    }
}
