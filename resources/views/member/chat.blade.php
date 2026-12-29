@extends('layouts.app')
@section('title', 'My Chat')

@section('content')
<div class="card mail-thread">
    <div class="card-header">
        <div class="mail-subject">
            <h3>Quickup team</h3>
            <span>Messages between you and the farm staff</span>
        </div>
    </div>
    @include('chat._messages', ['action' => route('member.chat.send'), 'replyTo' => 'the Quickup team'])
</div>
@endsection
