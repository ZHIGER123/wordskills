@extends('layouts.app', ['title' => 'Manage events'])
@section('content')
<div class="page-heading d-flex justify-content-between align-items-center">
    <h1>Manage Events</h1>
    <a class="btn btn-outline-secondary" href="{{ route('organizer.events.create') }}">Create new event</a>
</div>
@if($events->isEmpty())
    <div class="empty-state"><h2>No events yet</h2><p>Create your first event to start managing its tickets, sessions and rooms.</p><a class="btn btn-primary" href="{{ route('organizer.events.create') }}">Create new event</a></div>
@else
    <div class="row">
        @foreach($events as $event)
            <div class="col-sm-6 col-xl-4 mb-4">
                <a class="event-card" href="{{ route('organizer.events.show', $event->id) }}">
                    <h2>{{ $event->name }}</h2>
                    <div>{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</div>
                    <hr><strong>{{ number_format($event->registration_count) }} registrations</strong>
                </a>
            </div>
        @endforeach
    </div>
@endif
@endsection
