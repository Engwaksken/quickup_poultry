{{-- Three-dot menu. Fill it with <x-menu-link>, <x-menu-post> and <x-menu-delete>. --}}
@props(['label' => 'Actions'])
<div class="action-menu">
    <button type="button" class="action-menu-btn" aria-haspopup="true" aria-expanded="false" aria-label="{{ $label }}" title="{{ $label }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
    </button>
    <div class="action-menu-list" hidden>{{ $slot }}</div>
</div>
