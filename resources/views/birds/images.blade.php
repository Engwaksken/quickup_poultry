@extends('layouts.app')
@section('title', 'Growth Photos - '.$bird->tag_number)

@section('content')
<div class="card">
    <div class="card-header"><h3>Upload Monthly Growth Photo — {{ $bird->tag_number }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ route('birds.images.store', $bird) }}" enctype="multipart/form-data">
            @csrf
            <div class="grid-2">
                <div class="form-group">
                    <label>Month</label>
                    <input type="date" name="image_month" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Weight (kg)</label>
                    <input type="number" step="0.01" name="weight" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Photo</label>
                <input type="file" name="photo" class="form-control" accept="image/*" required>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Upload</button>
            <a href="{{ route('birds.index') }}" class="btn btn-secondary" data-modal-close>Back to Birds</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Growth History</h3></div>
    <div class="card-body">
        <div class="grid-3">
        @forelse($images as $img)
            <div class="photo-card">
                <img src="{{ asset($img->image_path) }}" alt="" loading="lazy" style="width:100%;border-radius:8px;">
                <p><strong>{{ $img->image_month->format('M Y') }}</strong> — {{ $img->weight }} kg</p>
                @if($img->notes)<p class="muted">{{ $img->notes }}</p>@endif
            </div>
        @empty
            <p>No growth photos uploaded yet.</p>
        @endforelse
        </div>
    </div>
</div>
@endsection
