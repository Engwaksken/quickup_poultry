{{-- One conversation: older messages fold to a single line, new ones and the last stay open.
     Needs $member, $messages, $action (where replies are sent) and $replyTo. --}}
@php $viewerIsMember = auth()->id() === $member->user_id; @endphp
<div data-chat-live data-version="{{ $messages->last()?->id }}">
    @forelse($messages as $message)
        @php
            $fromMember = $message->sender_user_id === $member->user_id;
            $mine = $message->sender_user_id === auth()->id();
            $isNew = !$message->is_read && $fromMember !== $viewerIsMember;
            $sender = $message->sender->name ?? ($fromMember ? $member->name : 'Staff');
        @endphp
        <details class="mail-message" @if($loop->last || $isNew) open @endif>
            <summary>
                <x-avatar :name="$sender" />
                <span class="mail-who">
                    <span class="mail-name">{{ $mine ? 'You' : $sender }}</span>
                    <span class="mail-to">to {{ $fromMember ? 'Quickup team' : ($viewerIsMember ? 'you' : $member->name) }}</span>
                    <span class="mail-peek">{{ Str::limit(Str::squish($message->message), 120) }}</span>
                </span>
                @if($isNew)<span class="mail-new">New</span>@endif
                <time class="mail-date" datetime="{{ $message->created_at->toIso8601String() }}" title="{{ $message->created_at->format('d M Y, H:i') }}">{{ $message->shortDate(true) }}</time>
            </summary>
            <div class="mail-body">{{ $message->message }}</div>
        </details>
    @empty
        <p class="mail-empty">No messages yet. Write the first one below.</p>
    @endforelse
</div>

<form method="POST" action="{{ $action }}" class="mail-reply">
    @csrf
    @unless($viewerIsMember && request()->routeIs('member.*'))<input type="hidden" name="member_id" value="{{ $member->id }}">@endunless
    <label for="reply">{{ $messages->isEmpty() ? 'Message' : 'Reply' }} to {{ $replyTo }}</label>
    <textarea id="reply" name="message" class="form-control" rows="4" maxlength="5000" required data-ctrl-enter>{{ old('message') }}</textarea>
    <div class="form-actions">
        <button type="submit" class="btn btn-primary" data-busy="Sending..."><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Send</button>
        <span class="form-hint">Ctrl + Enter also sends</span>
    </div>
</form>
