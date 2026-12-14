<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Actions\SendConversationMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationMessageResource;
use App\Http\Resources\ConversationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * The conversations clients started with the user's villain, which the
 * villain answers. Every query starts from the villain, so another villain's
 * conversation is a 404 (see EnsureUserHasVillain). The client's side is
 * Api\ConversationController.
 */
class ConversationController extends Controller
{
    /** Conversations per page of the list. */
    private const PER_PAGE = 20;

    /**
     * Latest message first, with how many the villain has not read.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $conversations = $request->user()->villain->conversations()
            ->with('villain', 'user', 'latestMessage')
            ->withUnreadFor(villainSide: true)
            ->latest('last_message_at')
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return ConversationResource::collection($conversations);
    }

    /**
     * The conversation with all its messages; what the client wrote is
     * marked as read.
     */
    public function show(Request $request, int $conversation): ConversationResource
    {
        $conversation = $request->user()->villain->conversations()->findOrFail($conversation);
        $conversation->markReadBy(villainSide: true);

        return new ConversationResource($conversation->load('villain', 'user', 'messages'));
    }

    /**
     * Add the villain's message, up to 2000 characters. A conversation whose
     * client deleted their account is closed: the reply answers 409.
     */
    public function reply(Request $request, int $conversation, SendConversationMessage $send): JsonResponse
    {
        $conversation = $request->user()->villain->conversations()->with('villain', 'user')->findOrFail($conversation);
        abort_unless($conversation->isOpen(), Response::HTTP_CONFLICT, __('This client deleted their account.'));

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $message = $send->handle($conversation, fromVillain: true, body: $validated['body']);

        return (new ConversationMessageResource($message))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
