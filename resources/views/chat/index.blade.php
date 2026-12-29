@extends('layouts.app')
@section('title', 'Member Chat')

@section('content')
<div class="chat-layout">
    <div class="chat-sidebar">
        @foreach($members as $member)
            <a href="{{ route('chat.index', ['member_id' => $member->id]) }}"
               class="chat-member {{ $activeMemberId == $member->id ? 'active' : '' }}">
                {{ $member->name }}
            </a>
        @endforeach
    </div>

    <div class="chat-window">
        <div class="chat-messages">
            @forelse($messages as $msg)
                <div class="chat-bubble {{ $msg->sender_user_id == auth()->id() ? 'me' : 'them' }}">
                    <p>{{ $msg->message }}</p>
                    <span class="chat-time">{{ $msg->created_at->format('d M H:i') }}</span>
                </div>
            @empty
                <p>No messages yet.</p>
            @endforelse
        </div>

        @if($activeMemberId)
        <form method="POST" action="{{ route('chat.send') }}" class="chat-form">
            @csrf
            <input type="hidden" name="member_id" value="{{ $activeMemberId }}">
            <input type="text" name="message" class="form-control" placeholder="Type a message..." required>
            <button type="submit" class="btn btn-primary">Send</button>
        </form>
        @endif
    </div>
</div>
@endsection
