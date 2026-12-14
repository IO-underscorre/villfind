<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\MessageResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * The messages received by the user's villain. Every query starts from the
 * villain, so another villain's message is a 404 (see EnsureUserHasVillain).
 */
class MessageController extends Controller
{
    /** Messages per page of the list. */
    private const PER_PAGE = 20;

    /**
     * Newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $messages = $request->user()->villain->messages()
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return MessageResource::collection($messages);
    }

    /**
     * One message of the villain's.
     */
    public function show(Request $request, int $message): MessageResource
    {
        return new MessageResource($request->user()->villain->messages()->findOrFail($message));
    }

    /**
     * Delete one message of the villain's for good: messages have no soft
     * delete.
     */
    public function destroy(Request $request, int $message): Response
    {
        $request->user()->villain->messages()->findOrFail($message)->delete();

        return response()->noContent();
    }
}
