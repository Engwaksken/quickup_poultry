@extends('layouts.app')
@section('title', $bird->exists ? 'Edit Bird' : 'Add Bird')

@section('content')
<div class="card">
    <div class="card-header"><h3>{{ $bird->exists ? 'Edit Bird' : 'Add Bird' }}</h3></div>
    <div class="card-body">
        <form method="POST" action="{{ $bird->exists ? route('birds.update', $bird) : route('birds.store') }}" enctype="multipart/form-data">
            @csrf
            @if($bird->exists) @method('PUT') @endif

            <div class="grid-2">
                <div class="form-group">
                    <label>Tag Number (leave blank to auto-generate)</label>
                    <input type="text" name="tag_number" class="form-control" value="{{ old('tag_number', $bird->tag_number) }}">
                </div>
                <div class="form-group">
                    <label>Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        @foreach(['hen','rooster','chick','broiler'] as $t)
                            <option value="{{ $t }}" @selected(old('type', $bird->type) == $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Weight (kg)</label>
                    <input type="number" step="0.01" name="weight" class="form-control" value="{{ old('weight', $bird->weight) }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Member</label>
                    <select name="member_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}" @selected(old('member_id', $bird->member_id) == $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Branch</label>
                    <select name="branch_id" class="form-control">
                        <option value="">— None —</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id', $bird->branch_id) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        @foreach(['active','sold','donated','dead','returned','reassigned'] as $st)
                            <option value="{{ $st }}" @selected(old('status', $bird->status) == $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Source</label>
                    <select name="source" class="form-control">
                        @foreach(['purchased','donated','invested','hatched'] as $src)
                            <option value="{{ $src }}" @selected(old('source', $bird->source) == $src)>{{ ucfirst($src) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Acquisition Date</label>
                    <input type="date" name="acquisition_date" class="form-control" value="{{ old('acquisition_date', optional($bird->acquisition_date)->format('Y-m-d')) }}">
                </div>
                <div class="form-group">
                    <label>Acquisition Cost</label>
                    <input type="number" step="0.01" name="acquisition_cost" class="form-control" value="{{ old('acquisition_cost', $bird->acquisition_cost) }}">
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control">{{ old('description', $bird->description) }}</textarea>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control">{{ old('notes', $bird->notes) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
            <a href="{{ route('birds.index') }}" class="btn btn-secondary" data-modal-close>Cancel</a>
        </form>
    </div>
</div>
@endsection
