<table class="table">
    <thead>
        <tr><th>Name</th><th>Location</th><th>Manager</th><th>Phone</th><th>Members</th><th>Birds</th><th>Status</th><th class="actions">Actions</th></tr>
    </thead>
    <tbody>
    @forelse($branches as $branch)
        <tr>
            <td>{{ $branch->name }}</td>
            <td>{{ $branch->location ?? '—' }}</td>
            <td>{{ $branch->manager_name ?? '—' }}</td>
            <td>{{ $branch->phone ?? '—' }}</td>
            <td>{{ $branch->members_count }}</td>
            <td>{{ $branch->birds_count }}</td>
            <td><span class="badge badge-{{ $branch->status }}">{{ ucfirst($branch->status) }}</span></td>
            <td class="actions">
                <x-action-menu>
                    <x-menu-view :title="$branch->name" />
                    <x-menu-link href="{{ route('branches.edit', $branch) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('branches.destroy', $branch) }}" confirm="Delete this branch?" />
                </x-action-menu>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty-row">No branches found.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $branches->links() }}
