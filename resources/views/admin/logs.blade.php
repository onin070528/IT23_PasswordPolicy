@extends('layout')
@section('content')
<div class="card shadow-sm"><div class="card-body">
    <h5>System activity logs</h5>
    <table class="table table-sm small">
        <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        @forelse($logs as $l)
            <tr>
                <td>{{ $l->created_at->format('M d, Y H:i:s') }}</td>
                <td>{{ $l->user?->name ?? '—' }}</td>
                <td><span class="badge bg-{{ str_contains($l->action, 'failed') ? 'danger' : 'secondary' }}">{{ $l->action }}</span></td>
                <td>{{ $l->details }}</td><td>{{ $l->ip }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted">No activity yet.</td></tr>
        @endforelse
    </table>
    {{ $logs->links('pagination::bootstrap-5') }}
</div></div>
@endsection
