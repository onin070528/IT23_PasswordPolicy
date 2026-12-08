@extends('layout')
@section('content')
<div class="mx-auto" style="max-width:400px">
    <div class="text-center my-4"><img src="/logo.png" alt="PasswordGuard" class="img-fluid" style="max-height:170px"></div>
    <div class="card shadow-sm"><div class="card-body">
        <h5 class="mb-3">Sign in</h5>
        <form method="post" action="/login">
            @csrf
            <input class="form-control mb-2 @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" placeholder="Email" required>
            @error('email')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            <input class="form-control" data-toggle="mb-3" type="password" name="password" placeholder="Password" required>
            <button class="btn btn-primary w-100">Login</button>
        </form>
        <div class="text-center mt-3 small">No account? <a href="/register">Register</a></div>
    </div></div>
</div>
@endsection
