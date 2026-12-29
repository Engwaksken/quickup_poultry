<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Member;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $members = Member::orderBy('name')->get();
        $activeMemberId = $request->input('member_id', $members->first()->id ?? null);

        $messages = $activeMemberId
            ? ChatMessage::where('member_id', $activeMemberId)->orderBy('created_at')->get()
            : collect();

        return view('chat.index', compact('members', 'activeMemberId', 'messages'));
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'message' => ['required', 'string'],
        ]);

        ChatMessage::create([
            'member_id' => $data['member_id'],
            'sender_user_id' => $request->user()->id,
            'receiver_user_id' => null,
            'message' => $data['message'],
        ]);

        return redirect()->route('chat.index', ['member_id' => $data['member_id']]);
    }
}
