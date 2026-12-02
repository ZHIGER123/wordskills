@extends('layouts.app', ['title' => $event ? 'Edit event' : 'Create event'])
@section('content')
<div class="page-heading"><h1>Manage Events</h1></div>
<h2 class="section-title">{{ $event ? 'Edit event' : 'Create new event' }}</h2>
<form method="post" action="{{ $event ? route('organizer.events.update', $event->id) : route('organizer.events.store') }}" class="form-panel">
    @csrf @if($event) @method('PUT') @endif
    <div class="form-group"><label for="name">Name</label><input id="name" class="form-control @error('name') is-invalid @enderror" name="name" maxlength="45" value="{{ old('name', $event->name ?? '') }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="form-group"><label for="slug">Slug</label><input id="slug" class="form-control @error('slug') is-invalid @enderror" name="slug" pattern="[a-z0-9-]+" value="{{ old('slug', $event->slug ?? '') }}" required><small class="form-text text-muted">Lowercase letters, numbers and hyphens only.</small>@error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
    <div class="form-group"><label for="date">Date</label><input id="date" class="form-control @error('date') is-invalid @enderror" type="date" name="date" value="{{ old('date', isset($event) ? $event->date->format('Y-m-d') : '') }}" required>@error('date')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <hr><button class="btn btn-primary" type="submit">Save event</button> <a class="btn btn-link" href="{{ $event ? route('organizer.events.show', $event->id) : route('organizer.events.index') }}">Cancel</a>
</form>
@endsection
