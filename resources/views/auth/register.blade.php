@extends('layout')
@section('content')
<div class="mx-auto" style="max-width:400px">
    <div class="text-center my-4"><img src="/logo.png" alt="PasswordGuard" class="img-fluid" style="max-height:170px"></div>
    <div class="card shadow-sm"><div class="card-body">
        <h5 class="mb-3">Create account</h5>
        <form method="post" action="/register">
            @csrf
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <input class="form-control mb-2" name="name" value="{{ old('name') }}" placeholder="Full name" required>
            <input class="form-control mb-2" type="email" name="email" value="{{ old('email') }}" placeholder="Email" required>
            <input class="form-control" data-toggle="mb-2" id="pw" type="password" name="password" placeholder="Password" autocomplete="new-password" required>
            <div class="progress mb-1" style="height:8px"><div id="bar" class="progress-bar" style="width:0"></div></div>
            <div id="strength" class="small fw-semibold mb-1"></div>
            <ul id="rules" class="list-unstyled small mb-2"></ul>
            <div id="tips" class="alert alert-info py-2 small d-none"></div>
            <input class="form-control" data-toggle="mb-3" type="password" name="password_confirmation" placeholder="Confirm password" autocomplete="new-password" required>
            <button class="btn btn-primary w-100">Register</button>
        </form>
        <div class="text-center mt-3 small">Already registered? <a href="/login">Sign in</a></div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const pw = document.getElementById('pw'), bar = document.getElementById('bar');
const colors = {Weak: 'bg-danger', Fair: 'bg-warning', Good: 'bg-info', Strong: 'bg-success'};
const render = r => {
    bar.style.width = r.score + '%';
    bar.className = 'progress-bar ' + (colors[r.strength] || '');
    document.getElementById('strength').textContent = pw.value ? 'Strength: ' + r.strength : '';
    document.getElementById('rules').innerHTML = r.rules.map(x =>
        `<li class="${x.met ? 'text-success' : 'text-danger'}">${x.met ? '✔' : '✖'} ${x.label}</li>`).join('') +
        (r.common ? '<li class="text-danger">✖ Common or easily guessed pattern</li>' : '');
    const tips = document.getElementById('tips');
    tips.classList.toggle('d-none', !pw.value || !r.tips.length);
    tips.innerHTML = '<b>Recommendations</b><ul class="mb-0">' + r.tips.map(t => `<li>${t}</li>`).join('') + '</ul>';
};
const check = () => fetch('/register/validate', {
    method: 'POST',
    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
    body: JSON.stringify({password: pw.value})
}).then(r => r.json()).then(render);
let t;
pw.addEventListener('input', () => { clearTimeout(t); t = setTimeout(check, 150); });
check();
</script>
@endpush
