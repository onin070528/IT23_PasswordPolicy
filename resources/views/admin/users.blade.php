@extends('layout')
@section('content')
<div class="card shadow-sm"><div class="card-body">
    <h5>User accounts</h5>
    <table class="table align-middle small">
        <thead><tr><th>Name</th><th>Email</th><th>Checks</th><th>Role</th><th></th></tr></thead>
        @foreach($users as $u)
            <tr>
                <td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->checks_count }}</td>
                <td>
                    @if($u->id !== auth()->id())
                    <form method="post" action="/admin/users/{{ $u->id }}/role" class="d-flex gap-1">
                        @csrf
                        <select name="role" class="form-select form-select-sm" style="width:110px" onchange="this.form.submit()">
                            <option value="user" @selected($u->role === 'user')>user</option>
                            <option value="admin" @selected($u->role === 'admin')>admin</option>
                        </select>
                    </form>
                    @else {{ $u->role }} (you) @endif
                </td>
                <td>
                    @if($u->id !== auth()->id())
                    <form method="post" action="/admin/users/{{ $u->id }}" onsubmit="return confirm('Remove this user?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Remove</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
</div></div>
@endsection
