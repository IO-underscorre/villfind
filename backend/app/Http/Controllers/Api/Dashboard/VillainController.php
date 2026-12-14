<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Actions\SaveVillain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\VillainRequest;
use App\Http\Resources\Dashboard\VillainResource;
use App\Models\Villain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The user's own villain: one per account, reached through the session, so
 * there is no id to guess. Forms with files are sent as multipart: an update
 * is a POST with "_method=PUT", since PHP reads files only from POST.
 */
class VillainController extends Controller
{
    /**
     * The villain with what its form needs.
     */
    public function show(Request $request): VillainResource
    {
        return $this->resource($request->user()->villain);
    }

    /**
     * Create the account's villain, for an account that registered as a client
     * or deleted its villain. An account has at most one: a second answers
     * 409.
     */
    public function store(VillainRequest $request, SaveVillain $save): JsonResponse
    {
        if ($request->user()->villain) {
            return response()->json([
                'message' => __('You already have a villain.'),
                'reason' => 'villain-exists',
            ], Response::HTTP_CONFLICT);
        }

        // A hidden villain is not replaced by a new one (see EnsureUserHasVillain)
        if ($request->user()->villainHiddenByAdmin()) {
            return response()->json([
                'message' => __('An administrator hid your villain from Villfind.'),
                'reason' => 'villain-hidden',
            ], Response::HTTP_FORBIDDEN);
        }

        $villain = new Villain;
        $villain->user_id = $request->user()->id;
        $save->handle($villain, $request->validated());

        return $this->resource($villain)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * "image_delete" and "cv_delete" remove the file when no new one is sent.
     */
    public function update(VillainRequest $request, SaveVillain $save): VillainResource
    {
        $villain = $save->handle($request->user()->villain, $request->validated(), [
            'image' => $request->boolean('image_delete'),
            'cv' => $request->boolean('cv_delete'),
        ]);

        return $this->resource($villain);
    }

    /**
     * Takes the villain off the showcase. It is soft-deleted and keeps its
     * files, orders, messages and reviews.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->villain->delete();

        return response()->noContent();
    }

    /**
     * The villain with its universe, skills and services.
     */
    private function resource(Villain $villain): VillainResource
    {
        return new VillainResource($villain->load('universe', 'skills', 'services'));
    }
}
