<table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Branch</th><th>Status</th><th>Last Login</th><th class="actions">Actions</th></tr></thead>
    <tbody>
    @forelse($users as $u)
        <tr>
            <td>{{ $u->name }}</td>
            <td>{{ $u->email }}</td>
            <td>{{ ucfirst(str_replace('_',' ',$u->role)) }}</td>
            <td>{{ $u->branch->name ?? '—' }}</td>
            <td><span class="badge badge-{{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
            <td>{{ $u->last_login?->format('d M Y H:i') ?? 'Never' }}</td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="$u->name" />
                    <x-menu-link href="{{ route('users.edit', $u) }}" icon="pen">Edit</x-menu-link>
                    @if($u->id !== auth()->id())
                    <x-menu-delete action="{{ route('users.destroy', $u) }}" confirm="Delete this user?" />
                    @endif
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="empty-row">No users found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $users->links() }}
