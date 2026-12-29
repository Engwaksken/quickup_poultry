@extends('layouts.app')
@section('title', $video->title)

@section('content')
<div class="card video-page">
    <div class="video-frame">
        @if($video->youtube_id)
            <iframe src="https://www.youtube-nocookie.com/embed/{{ $video->youtube_id }}" title="{{ $video->title }}" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @else
            <video src="{{ asset($video->file_path) }}" controls preload="metadata" playsinline>Your browser cannot play this video.</video>
        @endif
    </div>
    <div class="card-body">
        <div class="page-header">
            <div>
                <h2>{{ $video->title }}</h2>
                <p class="page-subtitle">{{ $video->category ?? 'General' }} · {{ $video->created_at->format('d M Y') }}</p>
            </div>
            <div class="toolbar-actions">
                <a href="{{ route('videos.index') }}" class="btn btn-secondary" data-modal-close>All videos</a>
                @if(auth()->user()->isAdmin())
                    <x-action-menu label="Video actions">
                        <x-menu-link href="{{ route('videos.edit', $video) }}" icon="pen">Edit</x-menu-link>
                        <x-menu-delete action="{{ route('videos.destroy', $video) }}" :confirm="'Delete the video '.$video->title.'? This cannot be undone.'" />
                    </x-action-menu>
                @endif
            </div>
        </div>
        @if($video->description)<p class="notes">{{ $video->description }}</p>@endif
    </div>
</div>
@endsection
