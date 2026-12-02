@extends('layouts.app', ['title' => 'Sign in — WorldSkills'])
@section('content')
<div class="login-wrap">
    <h1>WorldSkills Event Platform</h1>
    <hr>
    <h2>Please sign in</h2>
    @error('login')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
    <form method="post" action="{{ route('login.submit') }}" class="login-form">
        @csrf
        <input class="form-control form-control-lg" type="email" name="email" value="{{ old('email') }}" placeholder="Email" aria-label="Email" required autofocus>
        <input class="form-control form-control-lg" type="password" name="password" placeholder="Password" aria-label="Password" required>
        <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in</button>
    </form>
</div>
@endsection
