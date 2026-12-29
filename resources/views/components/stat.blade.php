@props(['icon', 'label', 'href' => null])
@if($href)<a href="{{ $href }}" class="stat-card">@else<div class="stat-card">@endif
<i class="fa-solid fa-{{ $icon }}" aria-hidden="true"></i><div><span class="stat-value">{{ $slot }}</span><span class="stat-label">{{ $label }}</span></div>
@if($href)</a>@else</div>@endif
