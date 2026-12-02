@extends('layouts.app', ['title' => $event->name, 'event' => $event])
@section('content')
<div class="page-heading d-flex justify-content-between align-items-start">
    <div><h1>{{ $event->name }}</h1><p class="text-muted mb-0">{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</p></div>
    <a class="btn btn-outline-secondary" href="{{ route('organizer.events.edit', $event->id) }}">Edit event</a>
</div>
<section class="content-section">
    <div class="section-heading"><h2>Tickets</h2><a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.tickets.create', $event->id) }}">Create new ticket</a></div>
    <div class="row">
        @forelse($event->tickets as $ticket)
            @php($validity = $ticket->special_validity)
            <div class="col-md-4 mb-3"><div class="resource-card"><div class="d-flex justify-content-between"><h3>{{ $ticket->name }}</h3><a href="{{ route('organizer.tickets.edit', [$event->id, $ticket->id]) }}">Edit</a></div><p class="mb-1">{{ number_format((float) $ticket->cost, 2) }}</p>
                @if(($validity['type'] ?? '') === 'date')<small>Available until {{ \Illuminate\Support\Carbon::parse($validity['date'])->format('F j, Y') }}</small>@elseif(($validity['type'] ?? '') === 'amount')<small>{{ $validity['amount'] }} tickets available</small>@endif
            </div></div>
        @empty <p class="text-muted">No tickets added yet.</p> @endforelse
    </div>
</section>
<section class="content-section">
    <div class="section-heading"><h2>Sessions</h2><a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.sessions.create', $event->id) }}">Create new session</a></div>
    <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Time</th><th>Type</th><th>Title</th><th>Speaker</th><th>Channel / room</th><th></th></tr></thead><tbody>
    @php($allSessions = $event->channels->flatMap(fn($channel) => $channel->rooms->flatMap(fn($room) => $room->sessions->map(fn($session) => ['session' => $session, 'room' => $room, 'channel' => $channel])))->sortBy(fn($row) => $row['session']->start))
    @forelse($allSessions as $row)
        <tr><td>{{ $row['session']->start->format('H:i') }}–{{ $row['session']->end->format('H:i') }}</td><td>{{ ucfirst($row['session']->type) }}</td><td>{{ $row['session']->title }}</td><td>{{ $row['session']->speaker }}</td><td>{{ $row['channel']->name }} / {{ $row['room']->name }}</td><td><a href="{{ route('organizer.sessions.edit', [$event->id, $row['session']->id]) }}">Edit</a></td></tr>
    @empty <tr><td colspan="6" class="text-muted">No sessions added yet.</td></tr> @endforelse
    </tbody></table></div>
</section>
<section class="content-section">
    <div class="section-heading"><h2>Channels</h2><a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.channels.create', $event->id) }}">Create new channel</a></div>
    <div class="row">@forelse($event->channels as $channel)<div class="col-md-4 mb-3"><div class="resource-card"><div class="d-flex justify-content-between"><h3>{{ $channel->name }}</h3><a href="{{ route('organizer.channels.edit', [$event->id, $channel->id]) }}">Edit</a></div><small>{{ $channel->rooms->sum(fn($room) => $room->sessions->count()) }} sessions, {{ $channel->rooms->count() }} rooms</small></div></div>@empty<p class="text-muted">No channels added yet.</p>@endforelse</div>
</section>
<section class="content-section">
    <div class="section-heading"><h2>Rooms</h2><a class="btn btn-sm btn-outline-secondary" href="{{ route('organizer.rooms.create', $event->id) }}">Create new room</a></div>
    <div class="table-responsive"><table class="table table-striped"><thead><tr><th>Name</th><th>Channel</th><th>Capacity</th><th></th></tr></thead><tbody>
    @php($allRooms = $event->channels->flatMap(fn($channel) => $channel->rooms->map(fn($room) => ['room' => $room, 'channel' => $channel])))
    @forelse($allRooms as $row)<tr><td>{{ $row['room']->name }}</td><td>{{ $row['channel']->name }}</td><td>{{ number_format($row['room']->capacity) }}</td><td><a href="{{ route('organizer.rooms.edit', [$event->id, $row['room']->id]) }}">Edit</a></td></tr>@empty<tr><td colspan="4" class="text-muted">No rooms added yet.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection
