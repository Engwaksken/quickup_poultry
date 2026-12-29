@extends('layouts.app')
@section('title', 'Member Chat')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Inbox</h3>
        <a href="{{ route('chat.create') }}" class="btn btn-primary"><i class="fa-solid fa-pen" aria-hidden="true"></i> Compose</a>
    </div>
    <div class="mail-filters" data-live-filters data-url="{{ route('chat.index') }}" data-target="#chat-results">
        <input type="search" name="q" class="form-control search-box" placeholder="Search messages" aria-label="Search names and messages" value="{{ request('q') }}">
        <select name="show" class="form-control" aria-label="Show">
            <option value="">All messages</option>
            <option value="unread" @selected(request('show') === 'unread')>Unread only</option>
        </select>
    </div>
    <div id="chat-results" data-live-region data-chat-live>
        @include('chat._list')
    </div>
</div>
@endsection
