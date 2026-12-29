@extends('layouts.app')
@section('title', 'Member Chat')

@section('content')
<div class="card mail-thread">
    <div class="card-header">
        <a href="{{ route('chat.index') }}" class="mail-back" aria-label="Back to inbox"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
        <div class="mail-subject">
            <h3>{{ $member->name }}</h3>
            <span>{{ collect([$member->membership_number, $member->phone, $member->email])->filter()->implode(' · ') }}</span>
        </div>
    </div>
    @include('chat._messages', ['action' => route('chat.send'), 'replyTo' => $member->name])
</div>
@endsection
