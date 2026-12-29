@extends('layouts.app')
@section('title', 'My Chat')

@section('content')
<div class="chat-window">
    <div class="chat-messages">
        @forelse($messages as $msg)
            <div class="chat-bubble {{ $msg->sender_user_id == auth()->id() ? 'me' : 'them' }}">
                <p>{{ $msg->message }}</p>
                <span class="chat-time">{{ $msg->created_at->format('d M H:i') }}</span>
            </div>
        @empty
            <p>No messages yet. Say hello!</p>
        @endforelse
    </div>

    <form method="POST" action="{{ route('member.chat.send') }}" class="chat-form">
        @csrf
        <input type="text" name="message" class="form-control" placeholder="Type a message..." required>
        <button type="submit" class="btn btn-primary">Send</button>
    </form>
</div>
@endsection
