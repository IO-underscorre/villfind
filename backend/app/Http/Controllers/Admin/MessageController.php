<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Villain;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    /**
     * Display the messages received by the user's villain.
     */
    public function index()
    {
        $villain = $this->userVillain();

        if (! $villain) {
            return redirect()->route('admin.villains.index');
        }

        $messages = Message::orderBy('created_at')->where('villain_id', $villain->id)->paginate(25)->onEachSide(0);

        foreach ($messages as $message) {
            $message->formatted_created_at = $message->created_at->format('d/m/Y - H:i');
            $message->mobile_created_at = $message->created_at->format('d/m/y');
        }

        $columns = [
            ['label' => 'Sender', 'field' => 'full_name'],
            ['label' => 'Sent', 'field' => 'formatted_created_at'],
        ];

        return view('admin.messages.index', compact('messages', 'columns'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Message $message)
    {
        if ($this->owns($message)) {
            $message->formatted_created_at = $message->created_at->format('d/m/Y - H:i');
            $message->mobile_formatted_created_at = $message->created_at->format('d/m/y');

            return view('admin.messages.show', compact('message'));
        }

        return redirect()->route('admin.messages.index')->with('error', 'Message not found!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Message $message)
    {
        if (! $this->owns($message)) {
            return redirect()->route('admin.messages.index')->with('error', 'Message not found!');
        }

        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Message deleted successfully');
    }

    private function userVillain(): ?Villain
    {
        return Villain::where('user_id', Auth::id())->first();
    }

    private function owns(Message $message): bool
    {
        $villain = $this->userVillain();

        return $villain && (int) $message->villain_id === $villain->id;
    }
}
