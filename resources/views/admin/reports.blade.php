@extends('layout')
@section('content')
<div class="card shadow-sm"><div class="card-body">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h5 class="mb-0">Password compliance report</h5>
            <div class="text-muted small">
                Overall: {{ $compliant }} of {{ $total }} checks compliant
                ({{ $total ? round($compliant / $total * 100) : 0 }}%)
            </div>
        </div>
        <a href="/admin/reports.csv" class="btn btn-sm btn-primary">Download CSV</a>
    </div>
    <table class="table table-sm align-middle small">
        <thead><tr><th>User</th><th>Role</th><th>Checks</th><th>Compliant</th><th>Compliance</th><th>Weak</th><th>Avg score</th></tr></thead>
        @foreach($rows as $u)
            @php $pct = $u->checks_count ? round($u->compliant_count / $u->checks_count * 100) : 0; @endphp
            <tr>
                <td>{{ $u->name }}<div class="text-muted">{{ $u->email }}</div></td>
                <td>{{ $u->role }}</td><td>{{ $u->checks_count }}</td><td>{{ $u->compliant_count }}</td>
                <td style="width:160px"><div class="progress" style="height:10px"><div class="progress-bar bg-{{ $pct >= 80 ? 'success' : ($pct >= 50 ? 'warning' : 'danger') }}" style="width:{{ $pct }}%"></div></div>{{ $pct }}%</td>
                <td>{{ $u->weak_count }}</td><td>{{ round($u->checks_avg_score ?? 0) }}</td>
            </tr>
        @endforeach
    </table>

    <h5 class="mt-4 mb-2">External systems (via API)</h5>
    <table class="table table-sm align-middle small">
        <thead><tr><th>System</th><th>User</th><th>Checks</th><th>Compliant</th><th>Weak</th><th>Avg score</th><th>Last check</th></tr></thead>
        @forelse($external as $e)
            <tr>
                <td>{{ $e->source }}</td><td>{{ $e->user_ref ?? '—' }}</td>
                <td>{{ $e->checks }}</td><td>{{ $e->compliant }}</td><td>{{ $e->weak }}</td>
                <td>{{ round($e->avg_score) }}</td><td>{{ \Illuminate\Support\Carbon::parse($e->last_at)->format('M d, Y H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-muted">No API checks yet.</td></tr>
        @endforelse
    </table>
</div></div>
@endsection
