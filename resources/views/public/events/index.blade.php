@extends('layouts.app', ['title' => 'Upcoming WorldSkills events'])
@section('content')
<div class="public-hero"><p class="eyebrow">WorldSkills Event Platform</p><h1>Upcoming events</h1><p>Explore conferences, talks and workshops hosted by the WorldSkills community.</p></div>
<div class="row">
    @forelse($events as $event)
        <div class="col-md-6 col-xl-4 mb-4"><a class="public-event-card" href="{{ route('public.events.show', [$event->organizer->slug, $event->slug]) }}"><span class="event-date">{{ \Illuminate\Support\Carbon::parse($event->date)->format('M j, Y') }}</span><h2>{{ $event->name }}</h2><p>{{ $event->organizer->name }}</p><span class="card-link">View event →</span></a></div>
    @empty
        <div class="col-12"><div class="empty-state"><h2>No upcoming events</h2><p>Check back soon for new event announcements.</p></div></div>
    @endforelse
</div>
@endsection
