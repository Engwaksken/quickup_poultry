@props(['confirm' => 'Delete this record? This cannot be undone.', 'label' => 'Delete'])
<form method="POST" data-confirm="{{ $confirm }}" {{ $attributes }}>
    @csrf @method('DELETE')
    <button type="submit" class="action-menu-item danger"><i class="fa-solid fa-trash" aria-hidden="true"></i><span>{{ $label }}</span></button>
</form>
