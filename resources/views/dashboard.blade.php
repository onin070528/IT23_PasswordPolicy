@extends('layout')

@push('styles')
<style>
    .dash-hero { background: linear-gradient(120deg, #0f4c81 0%, #2a7ab8 60%, #4a9d4f 130%); color: #fff; border-radius: 16px; }
    .dash-hero .btn-light { color: #0f4c81; font-weight: 600; }
    .kpi { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,76,129,.12); height: 100%; }
    .kpi .icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 1.15rem; font-weight: 700; }
    .kpi .value { font-size: 1.75rem; font-weight: 700; line-height: 1.1; }
    .panel { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(15,76,129,.12); }
    .panel h6 { font-weight: 700; color: #0f4c81; }
    .donut { --p: 0; width: 140px; height: 140px; border-radius: 50%; margin: 0 auto; display: grid; place-items: center;
        background: conic-gradient(#4a9d4f calc(var(--p) * 1%), #e4ebf3 0); }
    .donut > div { width: 104px; height: 104px; border-radius: 50%; background: #fff; display: grid; place-items: center; text-align: center; line-height: 1.1; }
    .donut b { font-size: 1.6rem; }
    .stack { display: flex; height: 16px; border-radius: 8px; overflow: hidden; background: #e4ebf3; }
    .dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; }
    .scroll-y { max-height: 330px; overflow-y: auto; }
    .empty { text-align: center; color: #6c7a89; padding: 1.5rem 0; }
    .quick a { text-decoration: none; }
    .quick .tile { border: 1px solid #dbe5f0; border-radius: 12px; padding: .75rem 1rem; transition: .15s; color: #0f4c81; font-weight: 600; background: #fff; }
    .quick .tile:hover { border-color: #0f4c81; background: #f3f8fd; }
</style>
@endpush

@section('content')
@php
    $rate = $total ? round($compliant / $total * 100) : 0;
    $violations = $total - $compliant;
    $strengths = ['Weak' => '#dc3545', 'Fair' => '#ffc107', 'Good' => '#0dcaf0', 'Strong' => '#4a9d4f'];
    $maxViolation = max($violationTypes ?: [1]);
    $kpis = [
        ['Total checks', $total, '#0f4c81', '#e3eef8', '#'],
        ['Compliance rate', $rate.'%', '#2e7d32', '#e6f4e7', '✓'],
        ['Policy violations', $violations, '#c62828', '#fdeaea', '!'],
        ['Common passwords', $common, '#b26a00', '#fff4dc', '⚠'],
        ['Average score', $avg.'/100', '#0277a8', '#e1f5fb', '★'],
    ];
@endphp

<div class="d-flex justify-content-end align-items-center small text-muted mb-2 gap-2">
    <span class="dot" style="background:#4a9d4f"></span>Live &middot; updated <span id="updated">just now</span>
    <span class="d-none d-md-inline">&middot; counts results from the Checker and connected systems</span>
</div>
<div id="dash">
{{-- Header --}}
<div class="dash-hero p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <div class="small opacity-75">{{ $admin ? 'Administrator overview' : 'Your personal overview' }}</div>
        <h3 class="mb-1">Welcome back, {{ auth()->user()->name }}</h3>
        <div class="opacity-90">
            @if($total === 0)
                No password checks saved yet. Run your first check to start tracking security.
            @elseif($rate >= 80)
                {{ $admin ? 'Overall' : 'Your' }} compliance is healthy at {{ $rate }}%.
            @else
                {{ $admin ? 'Overall' : 'Your' }} compliance is {{ $rate }}%. Review the alerts below to improve it.
            @endif
        </div>
    </div>
    <a href="/checker" class="btn btn-light btn-lg">Check a password</a>
</div>

{{-- KPIs --}}
<div class="row g-3 mb-4">
    @foreach($kpis as [$label, $val, $fg, $bg, $ico])
        <div class="col-6 col-md-4 col-xl">
            <div class="card kpi"><div class="card-body d-flex align-items-center gap-3">
                <div class="icon" style="background:{{ $bg }};color:{{ $fg }}">{{ $ico }}</div>
                <div><div class="text-muted small">{{ $label }}</div><div class="value">{{ $val }}</div></div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    {{-- Left column --}}
    <div class="col-lg-4">
        <div class="card panel mb-4"><div class="card-body">
            <h6 class="mb-3">Policy compliance</h6>
            <div class="donut" style="--p:{{ $rate }}"><div><div><b>{{ $rate }}%</b><div class="text-muted small">compliant</div></div></div></div>
            <div class="d-flex justify-content-center gap-4 small mt-3">
                <span><span class="dot" style="background:#4a9d4f"></span>Pass {{ $compliant }}</span>
                <span><span class="dot" style="background:#e4ebf3"></span>Fail {{ $violations }}</span>
            </div>
        </div></div>

        <div class="card panel mb-4"><div class="card-body">
            <h6 class="mb-3">Password strength</h6>
            <div class="stack mb-3">
                @foreach($strengths as $s => $color)
                    @php $n = $byStrength[$s] ?? 0; $pct = $total ? $n / $total * 100 : 0; @endphp
                    @if($pct > 0)<div style="width:{{ $pct }}%;background:{{ $color }}" title="{{ $s }}: {{ $n }}"></div>@endif
                @endforeach
            </div>
            @foreach($strengths as $s => $color)
                @php $n = $byStrength[$s] ?? 0; $pct = $total ? round($n / $total * 100) : 0; @endphp
                <div class="d-flex justify-content-between small py-1">
                    <span><span class="dot" style="background:{{ $color }}"></span>{{ $s }}</span>
                    <span class="text-muted">{{ $n }} &middot; {{ $pct }}%</span>
                </div>
            @endforeach
        </div></div>

        <div class="card panel"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Active password policy</h6>
                @if($admin)<a href="/admin/policy" class="small">Edit</a>@endif
            </div>
            <ul class="list-unstyled small mb-0">
                <li class="py-1">✔ Minimum {{ $policy->min_length }} characters</li>
                @if($policy->require_upper)<li class="py-1">✔ Uppercase letter</li>@endif
                @if($policy->require_lower)<li class="py-1">✔ Lowercase letter</li>@endif
                @if($policy->require_number)<li class="py-1">✔ Number</li>@endif
                @if($policy->require_special)<li class="py-1">✔ Special character</li>@endif
                <li class="py-1">✔ Not a common or easily guessed password</li>
            </ul>
        </div></div>
    </div>

    {{-- Right column --}}
    <div class="col-lg-8">
        @if($admin)
        <div class="quick row g-3 mb-4">
            @foreach(['/admin/policy' => 'Configure policy', '/admin/users' => 'Manage users', '/admin/reports' => 'Compliance reports', '/admin/logs' => 'Activity logs'] as $href => $label)
                <div class="col-6 col-md-3"><a href="{{ $href }}"><div class="tile text-center">{{ $label }}</div></a></div>
            @endforeach
        </div>
        @endif

        <div class="card panel mb-4"><div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0">Alert notifications</h6>
                <span class="badge rounded-pill {{ $alerts->count() ? 'bg-danger' : 'bg-success' }}">{{ $alerts->count() }}</span>
            </div>
            <div class="scroll-y">
            @forelse($alerts as $a)
                <div class="d-flex gap-3 align-items-start border rounded-3 p-2 mb-2 {{ $a->strength === 'Weak' ? 'border-danger-subtle bg-danger-subtle' : 'border-warning-subtle bg-warning-subtle' }}">
                    <span class="badge {{ $a->strength === 'Weak' ? 'bg-danger' : 'bg-warning text-dark' }} mt-1">{{ $a->strength }}</span>
                    <div class="flex-grow-1 small">
                        @if($admin)<b>{{ $a->user?->name ?? ($a->user_ref ?: $a->source) }}</b> &middot; @elseif($a->source)<b>{{ $a->source }}{{ $a->user_ref ? ' ('.$a->user_ref.')' : '' }}</b> &middot; @endif
                        {{ implode('; ', $a->violations) ?: 'Policy not met' }}
                    </div>
                    <div class="text-muted small text-nowrap">{{ $a->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <div class="empty"><div class="fs-3">✓</div>No alerts. All saved checks meet the policy.</div>
            @endforelse
            </div>
        </div></div>

        <div class="card panel mb-4"><div class="card-body">
            <h6 class="mb-3">Policy violation detection</h6>
            @forelse($violationTypes as $label => $n)
                <div class="mb-2">
                    <div class="d-flex justify-content-between small"><span>{{ $label }}</span><span class="fw-semibold">{{ $n }}</span></div>
                    <div class="progress" style="height:8px"><div class="progress-bar bg-danger" style="width:{{ $n / $maxViolation * 100 }}%"></div></div>
                </div>
            @empty
                <div class="empty">No violations detected.</div>
            @endforelse
        </div></div>

        <div class="card panel"><div class="card-body">
            <h6 class="mb-3">{{ $admin ? 'System activity log' : 'Recent checks' }}</h6>
            <div class="table-responsive">
            <table class="table table-hover align-middle small mb-0">
                <thead class="text-muted"><tr><th>{{ $admin ? 'User' : 'Source' }}</th><th>Strength</th><th>Score</th><th>Policy</th><th>Time</th></tr></thead>
                <tbody>
                @forelse($logs as $l)
                    <tr>
                        <td>{{ $admin ? ($l->user?->name ?? ($l->user_ref ?: $l->source)) : ($l->source ? $l->source.($l->user_ref ? ' ('.$l->user_ref.')' : '') : 'Checker') }}</td>
                        <td><span class="dot" style="background:{{ $strengths[$l->strength] ?? '#999' }}"></span>{{ $l->strength }}</td>
                        <td>{{ $l->score }}</td>
                        <td>{!! $l->compliant ? '<span class="badge bg-success">Pass</span>' : '<span class="badge bg-danger">Fail</span>' !!}</td>
                        <td class="text-muted">{{ $l->created_at->format('M d, H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No checks saved yet. <a href="/checker">Check a password</a> and save the result.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div></div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
// Re-fetch the dashboard every 10s and swap in fresh numbers (no manual refresh needed).
const refresh = () => fetch('/dashboard', {headers: {'X-Requested-With': 'XMLHttpRequest'}, cache: 'no-store'})
    .then(r => r.ok ? r.text() : Promise.reject())
    .then(html => {
        const next = new DOMParser().parseFromString(html, 'text/html').getElementById('dash');
        if (next) document.getElementById('dash').innerHTML = next.innerHTML;
        document.getElementById('updated').textContent = new Date().toLocaleTimeString();
    }).catch(() => {});
setInterval(() => { if (!document.hidden) refresh(); }, 10000);
document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
</script>
@endpush
