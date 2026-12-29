@extends('layouts.app')
@section('title', 'New Message')

@section('content')
<div class="card form-card">
    <div class="card-header"><h3>New Message</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('chat.send') }}">
            @csrf
            <x-select name="member_id" label="To" :options="$members->mapWithKeys(fn ($m) => [$m->id => trim($m->name.' · '.$m->membership_number, ' ·')])" placeholder="Choose a member" required />
            <x-field name="message" label="Message" type="textarea" rows="8" maxlength="5000" required data-ctrl-enter />
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-busy="Sending...">Send</button>
                <a href="{{ route('chat.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
