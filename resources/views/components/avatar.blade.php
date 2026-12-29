{{-- Round initial, with a colour that stays the same for each name. --}}
@props(['name'])
<span class="mail-avatar c{{ crc32($name) % 6 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
