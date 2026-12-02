@extends('layouts.app', ['title' => $event->name])
@section('content')
<a href="{{ route('home') }}" class="back-link">← All events</a>
<div class="public-hero event-detail-hero"><p class="eyebrow">{{ $organizer->name }}</p><h1>{{ $event->name }}</h1><p>{{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</p></div>
<div class="row">
    <div class="col-lg-8">
        <section class="content-section"><h2>Schedule</h2>
            @forelse($event->channels as $channel)
                <h3 class="channel-title">{{ $channel->name }}</h3>
                @foreach($channel->rooms as $room)
                    @foreach($room->sessions->sortBy('start') as $session)
                        <article class="schedule-card"><div class="schedule-time">{{ $session->start->format('H:i') }}–{{ $session->end->format('H:i') }}</div><div><h4>{{ $session->title }}</h4><p class="mb-1">{{ $session->speaker }} · {{ $room->name }} · {{ ucfirst($session->type) }}</p><p class="text-muted mb-0">{{ $session->description }}</p></div></article>
                    @endforeach
                @endforeach
            @empty <p class="text-muted">The schedule will be published soon.</p> @endforelse
        </section>
    </div>
    <div class="col-lg-4"><section class="content-section"><h2>Tickets</h2>
        @forelse($event->tickets as $ticket)<div class="ticket-summary"><h3>{{ $ticket->name }}</h3><strong>{{ number_format((float) $ticket->cost, 2) }}</strong>@if($ticket->special_validity)<p class="mb-0 mt-2">{{ ($ticket->special_validity['type'] ?? '') === 'date' ? 'Available until '.\Illuminate\Support\Carbon::parse($ticket->special_validity['date'])->format('F j, Y') : (($ticket->special_validity['amount'] ?? 0).' tickets available') }}</p>@endif</div>@empty<p class="text-muted">Tickets will be available soon.</p>@endforelse
    </section></div>
</div>
@endsection
