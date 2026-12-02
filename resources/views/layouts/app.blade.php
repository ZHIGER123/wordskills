<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'WorldSkills Event Platform' }}</title>
    <link rel="stylesheet" href="{{ asset('css/template.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<nav class="navbar navbar-dark bg-dark topbar">
    <a class="navbar-brand" href="{{ route('home') }}">Event Platform</a>
    <span class="navbar-text text-light">WorldSkills</span>
    <div class="ml-auto d-flex align-items-center">
        @if(session('organizer_id'))
            <span class="text-light mr-3">{{ session('organizer_name') }}</span>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-link text-light p-0" type="submit">Sign out</button></form>
        @else
            <a class="text-light" href="{{ route('login') }}">Organizer sign in</a>
        @endif
    </div>
</nav>
<div class="container-fluid app-shell">
    <div class="row">
        @if(session('organizer_id'))
            <aside class="col-md-3 col-lg-2 sidebar">
                <a class="nav-link" href="{{ route('organizer.events.index') }}">Manage events</a>
                @isset($event)
                    <div class="sidebar-event">{{ $event->name }}</div>
                    <a class="nav-link" href="{{ route('organizer.events.show', $event->id) }}">Overview</a>
                    <div class="sidebar-label">Reports</div>
                    <a class="nav-link" href="{{ route('organizer.capacity', $event->id) }}">Room capacity</a>
                @endisset
            </aside>
        @endif
        <main class="{{ session('organizer_id') ? 'col-md-9 col-lg-10' : 'col-12' }} content-area">
            @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
            @if($errors->any() && ! $errors->has('login'))
                <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
    @stack('scripts')
</body>
</html>
