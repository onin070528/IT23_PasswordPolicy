@extends('layout')
@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm"><div class="card-body">
            <h5>Password Policy Checker</h5>
            <p class="text-muted small">Results appear as you type. Your password is never stored. Recording a check also looks it up in known data breaches (only part of its hash is sent).</p>
            <div class="input-group mb-3">
                <input id="pw" type="password" class="form-control" data-toggle placeholder="Enter a password to check" autocomplete="off">
            </div>
            <div class="progress mb-1" style="height:12px"><div id="bar" class="progress-bar" style="width:0"></div></div>
            <div class="d-flex justify-content-between small mb-3"><span id="strength" class="fw-semibold">&mdash;</span><span id="status"></span></div>
            <ul id="rules" class="list-unstyled mb-3"></ul>
            <div id="breach" class="alert py-2 small d-none"></div>
            <div id="tips" class="alert alert-info py-2 small d-none"></div>
            <button id="save" class="btn btn-primary btn-lg w-100" disabled>Check &amp; record on dashboard</button>
            <div class="text-muted small mt-2">Typing shows live feedback only. Press this button (or Enter) to record the result so it counts on the dashboard.</div>
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm"><div class="card-body">
            <h6>My recent checks</h6>
            <table class="table table-sm small mb-0">
                <thead><tr><th>When</th><th>Strength</th><th>Policy</th></tr></thead>
                <tbody id="history">
                @forelse($history as $h)
                    <tr><td>{{ $h->created_at->diffForHumans() }}</td><td>{{ $h->strength }}</td>
                        <td>{!! $h->compliant ? '<span class="text-success">Pass</span>' : '<span class="text-danger">Fail</span>' !!}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-muted">No saved checks yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const pw = document.getElementById('pw'), bar = document.getElementById('bar'), save = document.getElementById('save');
const colors = {Weak: 'bg-danger', Fair: 'bg-warning', Good: 'bg-info', Strong: 'bg-success'};
const post = (url, password) => fetch(url, {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
    body: JSON.stringify({password})
}).then(r => r.json());

function render(r) {
    bar.style.width = r.score + '%';
    bar.className = 'progress-bar ' + (colors[r.strength] || '');
    document.getElementById('strength').textContent = pw.value ? 'Strength: ' + r.strength : '—';
    document.getElementById('status').innerHTML = !pw.value ? '' :
        (r.compliant ? '<span class="text-success fw-semibold">Meets policy</span>' : '<span class="text-danger fw-semibold">Does not meet policy</span>');
    document.getElementById('rules').innerHTML = r.rules.map(x =>
        `<li class="${x.met ? 'text-success' : 'text-danger'}">${x.met ? '✔' : '✖'} ${x.label}</li>`).join('') +
        (r.common ? '<li class="text-danger">✖ Common or easily guessed pattern</li>' : '');
    const tips = document.getElementById('tips');
    tips.classList.toggle('d-none', !pw.value || !r.tips.length);
    tips.innerHTML = '<b>Recommendations</b><ul class="mb-0">' + r.tips.map(t => `<li>${t}</li>`).join('') + '</ul>';
    // Live validation skips the breach lookup, so hide any earlier result.
    document.getElementById('breach').classList.add('d-none');
    save.disabled = !pw.value;
}

function showBreach(r) {
    const box = document.getElementById('breach');
    const [style, text] = r.breached === true ? ['alert-danger', 'This password was found in a known data breach. Do not use it.']
        : r.breached === false ? ['alert-success', 'Not found in any known data breach.']
        : ['alert-warning', 'Breach check unavailable. This result covers the policy rules only.'];
    box.className = 'alert py-2 small ' + style;
    box.textContent = text;
}

let t;
pw.addEventListener('input', () => { clearTimeout(t); save.textContent = 'Check & record on dashboard'; t = setTimeout(() => post('/checker/validate', pw.value).then(render), 150); });
function addHistory(r) {
    const history = document.getElementById('history');
    history.querySelector('td[colspan]')?.parentElement.remove();
    history.insertAdjacentHTML('afterbegin', `<tr><td>just now</td><td>${r.strength}</td><td><span class="${r.compliant ? 'text-success' : 'text-danger'}">${r.compliant ? 'Pass' : 'Fail'}</span></td></tr>`);
    while (history.rows.length > 10) history.deleteRow(-1);
}
const doSave = () => {
    if (!pw.value || save.disabled) return;
    save.disabled = true;
    save.textContent = 'Recording...';
    clearTimeout(t);
    post('/checker', pw.value).then(r => {
        render(r);
        showBreach(r);
        addHistory(r);
        save.textContent = 'Recorded ✓';
        save.disabled = true;
    }).catch(() => { save.textContent = 'Failed, try again'; save.disabled = false; });
};
save.onclick = doSave;
pw.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); doSave(); } });
post('/checker/validate', '').then(render);
</script>
@endpush
