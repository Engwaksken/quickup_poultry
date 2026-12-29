<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RespondsWithList;
use App\Models\ChatMessage;
use App\Models\Member;
use Illuminate\Http\Request;

/** Staff inbox. Each member has one conversation, shared by all staff. */
class ChatController extends Controller
{
    use RespondsWithList;

    public function index(Request $request)
    {
        if ($request->filled('member_id')) {
            return $this->conversation(Member::findOrFail($request->integer('member_id')));
        }

        $search = trim((string) $request->input('q'));

        $conversations = Member::query()
            ->whereHas('chatMessages')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('chatMessages', fn ($m) => $m->where('message', 'like', "%{$search}%"))))
            ->when($request->input('show') === 'unread', fn ($query) => $query
                ->whereHas('chatMessages', fn ($m) => $m->unreadByStaff()))
            ->with('latestChatMessage.sender')
            ->withCount(['chatMessages', 'chatMessages as unread_count' => fn ($m) => $m->unreadByStaff()])
            ->withMax('chatMessages', 'id')
            ->orderByDesc('chat_messages_max_id')
            ->paginate(25)
            ->withQueryString();

        return $this->renderList($request, 'chat.index', 'chat._list', compact('conversations'));
    }

    protected function conversation(Member $member)
    {
        $messages = $member->chatMessages()->with('sender')->orderBy('id')->get();

        // $messages still holds the old values, so the page can show what was new.
        $member->chatMessages()->unreadByStaff()->update(['is_read' => true]);

        return view('chat.show', compact('member', 'messages'));
    }

    public function create()
    {
        return view('chat.create', ['members' => Member::orderBy('name')->get()]);
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ChatMessage::create([
            'member_id' => $data['member_id'],
            'sender_user_id' => $request->user()->id,
            'message' => $data['message'],
        ]);

        return redirect()->route('chat.index', ['member_id' => $data['member_id']])->with('success', 'Message sent.');
    }
}
