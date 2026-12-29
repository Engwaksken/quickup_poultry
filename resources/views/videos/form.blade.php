@extends('layouts.app')
@section('title', $video->exists ? 'Edit Guide Video' : 'Add Guide Video')

@section('content')
@php $maxMb = (int) floor($maxBytes / 1048576); @endphp
@if(request('too_large'))
    <div class="alert alert-danger">That video is larger than the {{ $maxMb }} MB this server accepts. Choose a smaller file, or put it on YouTube and paste the link.</div>
@endif
<div class="card form-card">
    <div class="card-header"><h3>{{ $video->exists ? 'Edit '.$video->title : 'Add Guide Video' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $video->exists ? route('videos.update', $video) : route('videos.store') }}" enctype="multipart/form-data">
            @csrf
            @if($video->exists) @method('PUT') @endif
            <div class="grid-2">
                <x-field name="title" label="Title" :value="$video->title" required maxlength="150" placeholder="e.g. How to vaccinate chicks" />
                <x-field name="category" label="Topic" :value="$video->category" maxlength="60" :options="$categories->merge(['Poultry care', 'Crops', 'Using this system'])->unique()" />
            </div>
            <x-field name="description" label="Description" type="textarea" :value="$video->description" />

            <fieldset class="choice">
                <legend>{{ $video->exists ? 'Replace the video (optional)' : 'The video: upload a file or link to YouTube' }}</legend>
                <x-field name="video_file" label="Video file" type="file" accept="video/mp4,video/webm,video/quicktime,.mp4,.m4v,.webm,.mov" data-max-bytes="{{ $maxBytes }}" :hint="'MP4 works best. Up to '.$maxMb.' MB.'" />
                <x-field name="youtube_url" label="Or YouTube link" type="url" :value="$video->youtube_id ? 'https://youtu.be/'.$video->youtube_id : null" placeholder="https://www.youtube.com/watch?v=..." />
            </fieldset>

            <x-select name="audience" label="Who can watch?" :options="\App\Models\GuideVideo::AUDIENCES" :value="$video->audience" required />
            <label class="check">
                <input type="checkbox" name="is_published" value="1" @checked(session()->hasOldInput() ? old('is_published') : $video->is_published)>
                <span>Show this video now. Untick to keep it hidden from everyone except admins.</span>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" data-busy="Uploading, keep this page open...">Save</button>
                <a href="{{ route('videos.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
