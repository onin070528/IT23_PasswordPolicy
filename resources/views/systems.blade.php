@extends('layout')
@section('content')
@if(session('newKey'))
<div class="alert alert-warning">
    <b>Copy this API key now. It will not be shown again.</b>
    <input class="form-control font-monospace my-2" value="{{ session('newKey') }}" aria-label="New API key" readonly onclick="this.select()">
    <div class="small">Give it to the system's developer together with the API address below.</div>
</div>
@endif

<div class="card shadow-sm mb-4"><div class="card-body">
    <h5>Register a system</h5>
    <p class="text-muted small">API address: <code>{{ url('/api/v1') }}</code></p>
    <form method="post" action="/systems" class="d-flex gap-2">
        @csrf
        <input name="name" class="form-control @error('name') is-invalid @enderror" placeholder="System name, e.g. Enrollment System" value="{{ old('name') }}" maxlength="100" required>
        <button class="btn btn-primary">Register</button>
    </form>
    @error('name')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div></div>

<div class="card shadow-sm"><div class="card-body">
    <h5>{{ auth()->user()->role === 'admin' ? 'All connected systems' : 'My systems' }}</h5>
    <table class="table align-middle small">
        <thead><tr><th>Name</th>@if(auth()->user()->role === 'admin')<th>Owner</th>@endif<th>Key starts with</th><th>Registered</th><th>Last connected</th><th>Status</th><th></th></tr></thead>
        @forelse($systems as $s)
            <tr>
                <td>{{ $s->name }}</td>@if(auth()->user()->role === 'admin')<td>{{ $s->user?->email ?? 'Command line' }}</td>@endif<td><code>{{ $s->prefix }}</code></td>
                <td>{{ $s->created_at->format('M j, Y') }}</td>
                <td>{{ $s->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                <td>{!! $s->revoked_at ? '<span class="text-danger">Revoked</span>' : '<span class="text-success">Active</span>' !!}</td>
                <td>
                    @unless($s->revoked_at)
                    <form method="post" action="/systems/{{ $s->id }}" onsubmit="return confirm('Revoke this key? The system will stop connecting immediately.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Revoke</button>
                    </form>
                    @endunless
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted">No systems registered yet.</td></tr>
        @endforelse
    </table>
</div></div>
@endsection
