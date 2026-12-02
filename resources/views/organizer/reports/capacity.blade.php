@extends('layouts.app', ['title' => 'Room capacity', 'event' => $event])
@section('content')
<div class="page-heading"><h1>Room Capacity</h1><p class="text-muted">{{ $event->name }} · {{ \Illuminate\Support\Carbon::parse($event->date)->format('F j, Y') }}</p></div>
@php($maxValue = max(1, collect($chartData)->max(fn($row) => max($row['attendees'], $row['capacity']) ) ?? 1))
<div class="chart-legend"><span><i class="legend-dot attendee-dot"></i>Participants</span><span><i class="legend-dot capacity-dot"></i>Capacity</span><span><i class="legend-dot over-dot"></i>Over capacity</span></div>
<div class="room-chart" role="img" aria-label="Room capacity and workshop attendance by session">
    <div class="chart-y-label">Participants / capacity</div>
    <div class="chart-plot">
        <div class="chart-grid"><span>{{ $maxValue }}</span><span>{{ (int) round($maxValue * .75) }}</span><span>{{ (int) round($maxValue * .5) }}</span><span>{{ (int) round($maxValue * .25) }}</span><span>0</span></div>
        <div class="chart-bars">
            @forelse($chartData as $row)
                <div class="chart-group">
                    <div class="bar-pair">
                        <div class="chart-bar {{ $row['overCapacity'] ? 'is-over' : 'is-attendee' }}" style="height: {{ max(2, (int) round($row['attendees'] / $maxValue * 280)) }}px" title="{{ $row['attendees'] }} participants"><span>{{ $row['attendees'] }}</span></div>
                        <div class="chart-bar is-capacity" style="height: {{ max(2, (int) round($row['capacity'] / $maxValue * 280)) }}px" title="{{ $row['capacity'] }} capacity"><span>{{ $row['capacity'] }}</span></div>
                    </div>
                    <div class="chart-label">{{ $row['label'] }}</div>
                </div>
            @empty <p class="text-muted">No sessions to chart yet.</p> @endforelse
        </div>
    </div>
    <div class="chart-x-label">Sessions</div>
</div>
<p class="text-muted mt-3">Talk sessions do not require registration; workshop attendance is counted from session registrations. A red participants bar exceeds the room capacity.</p>
@endsection
