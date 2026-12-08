<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PasswordGuard</title>
    <link rel="icon" href="/icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --pg-blue: #0f4c81; --pg-green: #4a9d4f; --bs-body-font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif; }
        body { background: #f3f7fb; font-family: var(--bs-body-font-family); color: #1f2d3d; letter-spacing: -0.003em; -webkit-font-smoothing: antialiased; }
        h1, h2, h3, h4, h5, h6 { font-weight: 700; letter-spacing: -0.02em; }
        .navbar { background: #fff; border-bottom: 3px solid var(--pg-blue); padding: 1rem 0; box-shadow: 0 2px 8px rgba(15,76,129,.08); }
        .navbar .nav-link { font-size: 1.05rem; font-weight: 500; color: #44546a; padding: .6rem 1.1rem !important; border-radius: 10px; margin: 0 .15rem; }
        .navbar .nav-link:hover { background: #eef4fa; color: var(--pg-blue); }
        .navbar .nav-link.active { background: #e3eef8; }
        .user-chip { display: flex; align-items: center; gap: .65rem; }
        .avatar { width: 42px; height: 42px; border-radius: 50%; background: var(--pg-blue); color: #fff; display: grid; place-items: center; font-weight: 600; font-size: 1.05rem; }
        .user-meta { line-height: 1.2; }
        .user-meta .n { font-weight: 600; font-size: .95rem; }
        .user-meta .r { font-size: .78rem; color: #6c7a89; text-transform: capitalize; }
        .btn-logout { width: 46px; height: 46px; padding: 0; display: grid; place-items: center; border-radius: 12px; border: 1px solid #d5dfeb; background: #fff; color: #c62828; }
        .btn-logout:hover { background: #c62828; border-color: #c62828; color: #fff; }
        .btn-primary { background: var(--pg-blue); border-color: var(--pg-blue); }
        .btn-primary:hover { background: #0b3a64; border-color: #0b3a64; }
        .nav-link.active { color: var(--pg-blue) !important; font-weight: 600; }
    </style>
    @stack('styles')
</head>
<body>
@auth
<nav class="navbar navbar-expand-md mb-4">
    <div class="container">
        <a class="navbar-brand" href="/"><img src="/logo.png" alt="PasswordGuard" height="64"></a>
        <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link {{ request()->is('dashboard') ? 'active' : '' }}" href="/dashboard">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link {{ request()->is('checker') ? 'active' : '' }}" href="/checker">Checker</a></li>
            <li class="nav-item"><a class="nav-link {{ request()->is('systems') ? 'active' : '' }}" href="/systems">Systems</a></li>
            @if(auth()->user()->role !== 'admin')
                <li class="nav-item"><a class="nav-link {{ request()->is('my-policy') ? 'active' : '' }}" href="/my-policy">My Policy</a></li>
            @endif
            @if(auth()->user()->role === 'admin')
                <li class="nav-item"><a class="nav-link {{ request()->is('admin/policy') ? 'active' : '' }}" href="/admin/policy">Policy</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('admin/users') ? 'active' : '' }}" href="/admin/users">Users</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('admin/reports*') ? 'active' : '' }}" href="/admin/reports">Reports</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->is('admin/logs') ? 'active' : '' }}" href="/admin/logs">Logs</a></li>
            @endif
        </ul>
        <form method="post" action="/logout" class="d-flex align-items-center gap-3">
            @csrf
            <div class="user-chip">
                <div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="user-meta d-none d-sm-block">
                    <div class="n">{{ auth()->user()->name }}</div>
                    <div class="r">{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Registered user' }}</div>
                </div>
            </div>
            <button class="btn-logout" title="Log out" aria-label="Log out">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z"/><path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/></svg>
            </button>
        </form>
    </div>
</nav>
@endauth
<main class="container pb-5">
    @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
    @yield('content')
</main>
<script>
// Show/Hide toggle for every password field marked data-toggle (login, register).
const EYE_CLOSED = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7 7 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/><path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/></svg>';
const EYE_OPEN = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>';
document.querySelectorAll('input[data-toggle]').forEach(input => {
    let wrap = input.parentNode;
    if (!wrap.classList.contains('input-group')) {
        wrap = document.createElement('div');
        wrap.className = 'input-group ' + (input.dataset.toggle || 'mb-2');
        input.classList.remove('mb-2', 'mb-3');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
    }
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-outline-secondary';
    btn.innerHTML = EYE_CLOSED;
    btn.setAttribute('aria-label', 'Show password');
    btn.onclick = () => {
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        btn.innerHTML = hidden ? EYE_OPEN : EYE_CLOSED;
        btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
    };
    wrap.appendChild(btn);
});
</script>
@stack('scripts')
</body>
</html>
