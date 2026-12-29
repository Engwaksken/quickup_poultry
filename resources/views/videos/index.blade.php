@extends('layouts.app')
@section('title', 'Guide Videos')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="page-header">
    <form method="GET" class="filter-bar">
        <input type="text" name="q" class="form-control search-box" placeholder="Search guides..." aria-label="Search guides" value="{{ request('q') }}">
        <select name="category" class="form-control" aria-label="Topic" onchange="this.form.submit()">
            <option value="">All topics</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">Search</button>
    </form>
    @if($isAdmin)
        <a href="{{ route('videos.create') }}" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Add Video</a>
    @endif
</div>

<div class="video-grid">
@forelse($videos as $video)
    <article class="card video-card">
        <a href="{{ route('videos.show', $video) }}" class="video-thumb" aria-label="Watch {{ $video->title }}">
            @if($video->youtube_id)
                <img src="https://i.ytimg.com/vi/{{ $video->youtube_id }}/hqdefault.jpg" alt="" loading="lazy">
            @else
                <video src="{{ asset($video->file_path) }}#t=1" preload="metadata" muted playsinline tabindex="-1"></video>
            @endif
            <span class="video-play"><i class="fa-solid fa-play"></i></span>
        </a>
        <div class="video-info">
            <div>
                <h3><a href="{{ route('videos.show', $video) }}">{{ $video->title }}</a></h3>
                <p class="muted">{{ $video->category ?? 'General' }} · {{ $video->created_at->format('d M Y') }}</p>
                @if($isAdmin && !$video->is_published)<span class="badge badge-inactive">Hidden</span>@endif
                @if($isAdmin && $video->audience === 'staff')<span class="badge badge-pending">Staff only</span>@endif
            </div>
            @if($isAdmin)
                <x-action-menu :label="'Actions for '.$video->title">
                    <x-menu-link href="{{ route('videos.edit', $video) }}" icon="pen">Edit</x-menu-link>
                    <x-menu-delete action="{{ route('videos.destroy', $video) }}" :confirm="'Delete the video '.$video->title.'? This cannot be undone.'" />
                </x-action-menu>
            @endif
        </div>
    </article>
@empty
    <div class="card empty-state">
        <h3>No guide videos {{ request()->hasAny(['q', 'category']) ? 'match your search' : 'yet' }}</h3>
        @if($isAdmin)<p>Use Add Video to upload one or link to YouTube.</p>@endif
    </div>
@endforelse
</div>
{{ $videos->links() }}
@endsection
