@extends('layouts.app', ['title' => ucfirst($item ? 'Edit '.$kind : 'Create new '.$kind), 'event' => $event])
@section('content')
<div class="page-heading"><h1>{{ $event->name }}</h1><p class="text-muted">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</p></div>
@php
    $validity = $item && $kind === 'ticket' ? ($item->special_validity ?? []) : [];
    $action = match($kind) {
        'ticket' => $item ? route('organizer.tickets.update', [$event->id, $item->id]) : route('organizer.tickets.store', $event->id),
        'session' => $item ? route('organizer.sessions.update', [$event->id, $item->id]) : route('organizer.sessions.store', $event->id),
        'channel' => $item ? route('organizer.channels.update', [$event->id, $item->id]) : route('organizer.channels.store', $event->id),
        default => $item ? route('organizer.rooms.update', [$event->id, $item->id]) : route('organizer.rooms.store', $event->id),
    };
@endphp
<h2 class="section-title">{{ $item ? 'Edit '.$kind : 'Create new '.$kind }}</h2>
<form method="post" action="{{ $action }}" class="form-panel">
    @csrf @if($item) @method('PUT') @endif
    @if($kind === 'ticket')
        <div class="form-group"><label>Name</label><input class="form-control" name="name" maxlength="45" value="{{ old('name', $item->name ?? '') }}" required></div>
        <div class="form-group"><label>Cost</label><input class="form-control" type="number" step="0.01" min="0" name="cost" value="{{ old('cost', $item->cost ?? '0') }}" required></div>
        <div class="form-group"><label>Special validity</label><select class="form-control" name="validity"><option value="none" @selected(old('validity', $validity['type'] ?? 'none') === 'none')>None</option><option value="date" @selected(old('validity', $validity['type'] ?? '') === 'date')>Available until date</option><option value="amount" @selected(old('validity', $validity['type'] ?? '') === 'amount')>Limited amount</option></select></div>
        <div class="form-group"><label>Maximum amount of tickets to be sold</label><input class="form-control" type="number" min="1" name="amount" value="{{ old('amount', $validity['amount'] ?? '') }}"></div>
        <div class="form-group"><label>Tickets can be sold until</label><input class="form-control" type="date" name="valid_until" value="{{ old('valid_until', $validity['date'] ?? '') }}"></div>
    @elseif($kind === 'session')
        <div class="form-group"><label>Type</label><select class="form-control" name="type"><option value="talk" @selected(old('type', $item->type ?? 'talk') === 'talk')>Talk</option><option value="workshop" @selected(old('type', $item->type ?? '') === 'workshop')>Workshop</option></select></div>
        <div class="form-group"><label>Title</label><input class="form-control" name="title" maxlength="255" value="{{ old('title', $item->title ?? '') }}" required></div>
        <div class="form-group"><label>Speaker</label><input class="form-control" name="speaker" maxlength="45" value="{{ old('speaker', $item->speaker ?? '') }}" required></div>
        <div class="form-group"><label>Room</label><select class="form-control" name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected((string) old('room_id', $item->room_id ?? '') === (string) $room->id)>{{ $room->name }} / {{ $room->channel->name }}</option>@endforeach</select></div>
        <div class="form-group"><label>Cost (optional)</label><input class="form-control" type="number" step="0.01" min="0" name="cost" value="{{ old('cost', $item->cost ?? '') }}"></div>
        <div class="form-row"><div class="form-group col-md-6"><label>Start</label><input class="form-control" type="datetime-local" name="start" value="{{ old('start', isset($item) ? $item->start->format('Y-m-d\\TH:i') : '') }}" required></div><div class="form-group col-md-6"><label>End</label><input class="form-control" type="datetime-local" name="end" value="{{ old('end', isset($item) ? $item->end->format('Y-m-d\\TH:i') : '') }}" required></div></div>
        <div class="form-group"><label>Description</label><textarea class="form-control" rows="5" name="description" required>{{ old('description', $item->description ?? '') }}</textarea></div>
    @elseif($kind === 'channel')
        <div class="form-group"><label>Name</label><input class="form-control" name="name" maxlength="45" value="{{ old('name', $item->name ?? '') }}" required></div>
    @else
        <div class="form-group"><label>Name</label><input class="form-control" name="name" maxlength="45" value="{{ old('name', $item->name ?? '') }}" required></div>
        <div class="form-group"><label>Channel</label><select class="form-control" name="channel_id" required>@foreach($channels as $channel)<option value="{{ $channel->id }}" @selected((string) old('channel_id', $item->channel_id ?? '') === (string) $channel->id)>{{ $channel->name }}</option>@endforeach</select></div>
        <div class="form-group"><label>Capacity</label><input class="form-control" type="number" min="1" name="capacity" value="{{ old('capacity', $item->capacity ?? '') }}" required></div>
    @endif
    <hr><button class="btn btn-primary" type="submit">Save {{ $kind }}</button> <a class="btn btn-link" href="{{ route('organizer.events.show', $event->id) }}">Cancel</a>
</form>
@endsection
