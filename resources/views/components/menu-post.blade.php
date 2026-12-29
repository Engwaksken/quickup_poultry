@props(['icon' => null])
<form method="POST" {{ $attributes }}>
    @csrf
    <button type="submit" class="action-menu-item">@if($icon)<i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>@endif<span>{{ $slot }}</span></button>
</form>
