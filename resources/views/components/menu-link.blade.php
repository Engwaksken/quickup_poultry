@props(['icon' => null])
<a {{ $attributes->merge(['class' => 'action-menu-item']) }}>@if($icon)<i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i>@endif<span>{{ $slot }}</span></a>
