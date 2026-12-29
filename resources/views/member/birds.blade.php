@extends('layouts.app')
@section('title', 'My Birds')

@section('content')
<div class="card">
    <div class="card-header"><h3>My Birds</h3></div>
    <div class="card-body">
        <table class="table">
            <thead><tr><th>Photo</th><th>Tag</th><th>Type</th><th>Weight</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($birds as $bird)
                <tr>
                    <td>
                        @if($bird->photo)
                            <img src="{{ asset($bird->photo) }}" alt="" loading="lazy" style="width:40px;height:40px;object-fit:cover;border-radius:6px;">
                        @else
                            <i class="fa-solid fa-dove"></i>
                        @endif
                    </td>
                    <td>{{ $bird->tag_number }}</td>
                    <td>{{ ucfirst($bird->type) }}</td>
                    <td>{{ $bird->weight }} kg</td>
                    <td><span class="badge badge-{{ $bird->status }}">{{ ucfirst($bird->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5">You have no birds registered yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $birds->links() }}
    </div>
</div>
@endsection
