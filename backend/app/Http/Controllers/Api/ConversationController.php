<?php

namespace App\Http\Controllers\Api;

use App\Actions\SendConversationMessage;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationMessageResource;
use App\Http\Resources\ConversationResource;
use App\Models\Conversation;
use App\Models\Villain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The logged-in account's conversations with villains, as their client.
 * Every query starts from the account, so another account's conversation is
 * a 404. The villain's side is Dashboard\ConversationController.
 */
class ConversationController extends Controller
{
    /** Conversations per page of the list. */
    private const PER_PAGE = 20;

    /**
     * Latest message first, with how many the client has not read.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $conversations = $request->user()->conversations()
            ->with('villain', 'user', 'latestMessage')
            ->withUnreadFor(villainSide: false)
            ->latest('last_message_at')
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return ConversationResource::collection($conversations);
    }

    /**
     * Write to a villain from its page: the first message starts the
     * conversation, a later one continues it. {villain} resolves only to a
     * villain on the showcase.
     */
    public function start(Request $request, Villain $villain, SendConversationMessage $send): JsonResponse
    {
        Gate::authorize('create', [Conversation::class, $villain]);

        $body = $this->validateBody($request);

        $conversations = $request->user()->conversations();
        $conversation = $conversations->clone()->where('villain_id', $villain->id)->first()
            ?? $conversations->forceCreate(['villain_id' => $villain->id]);
        $send->handle($conversation, fromVillain: false, body: $body);

        return (new ConversationResource($conversation->load('villain', 'user', 'latestMessage')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * The conversation with all its messages; what the villain wrote is
     * marked as read.
     */
    public function show(Request $request, int $conversation): ConversationResource
    {
        $conversation = $request->user()->conversations()->findOrFail($conversation);
        $conversation->markReadBy(villainSide: false);

        return new ConversationResource($conversation->load('villain', 'user', 'messages'));
    }

    /**
     * Add the client's message. A conversation whose villain left the
     * showcase is closed: the reply answers 409.
     */
    public function reply(Request $request, int $conversation, SendConversationMessage $send): JsonResponse
    {
        $conversation = $request->user()->conversations()->with('villain', 'user')->findOrFail($conversation);
        abort_unless($conversation->isOpen(), Response::HTTP_CONFLICT, __('This villain is no longer on Villfind.'));

        $message = $send->handle($conversation, fromVillain: false, body: $this->validateBody($request));

        return (new ConversationMessageResource($message))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * The text of a message: required, up to 2000 characters.
     */
    private function validateBody(Request $request): string
    {
        return $request->validate([
            'body' => 'required|string|max:2000',
        ])['body'];
    }
}
