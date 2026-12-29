@forelse($conversations as $member)
    @php $last = $member->latestChatMessage; @endphp
    <a href="{{ route('chat.index', ['member_id' => $member->id]) }}" class="mail-row {{ $member->unread_count ? 'unread' : '' }}">
        <x-avatar :name="$member->name" />
        <span class="mail-from"><span class="mail-name">{{ $member->name }}</span>@if($member->chat_messages_count > 1) <span class="mail-count">{{ $member->chat_messages_count }}</span>@endif</span>
        <span class="mail-snippet">@if($last->sender_user_id !== $member->user_id){{ $last->sender_user_id === auth()->id() ? 'You' : ($last->sender->name ?? 'Staff') }}: @endif{{ Str::limit(Str::squish($last->message), 160) }}</span>
        @if($member->unread_count)<span class="mail-new">{{ $member->unread_count }} new</span>@endif
        <time class="mail-date" datetime="{{ $last->created_at->toIso8601String() }}">{{ $last->shortDate() }}</time>
    </a>
@empty
    <p class="mail-empty">{{ request('q') || request('show') ? 'No conversations match.' : 'No messages yet. Use Compose to write to a member.' }}</p>
@endforelse
{{ $conversations->links() }}
