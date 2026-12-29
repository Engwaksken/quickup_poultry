{{-- Shows a table row as a readable pop-up. "extra" adds details that have no column, such as notes. --}}
@props(['title' => 'Details', 'extra' => []])
<button type="button" class="action-menu-item" data-view-row data-title="{{ $title }}" data-extra="{{ json_encode(array_filter($extra, fn ($value) => filled($value))) }}"><i class="fa-solid fa-eye" aria-hidden="true"></i><span>View</span></button>
