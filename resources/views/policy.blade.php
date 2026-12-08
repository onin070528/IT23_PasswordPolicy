@extends('layout')
@section('content')
<div class="card shadow-sm mx-auto" style="max-width:480px"><div class="card-body">
    <h5>{{ $title }}</h5>
    @if($action === '/my-policy')
        <p class="text-muted small">Applies to password checks from your connected systems. {{ $policy->user_id ? 'You are using your own policy.' : 'You are using the default policy until you save your own.' }}</p>
    @endif
    @error('min_length')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
    <form method="post" action="{{ $action }}">
        @csrf
        <label class="form-label">Minimum length</label>
        <input type="number" name="min_length" class="form-control mb-3" min="4" max="64" value="{{ old('min_length', $policy->min_length) }}">
        @foreach(['require_upper' => 'Uppercase letter', 'require_lower' => 'Lowercase letter', 'require_number' => 'Number', 'require_special' => 'Special character'] as $k => $label)
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="{{ $k }}" value="1" id="{{ $k }}" @checked($policy->$k)>
                <label class="form-check-label" for="{{ $k }}">Require {{ strtolower($label) }}</label>
            </div>
        @endforeach
        <button class="btn btn-primary mt-3">Save policy</button>
    </form>
    @if($action === '/my-policy' && $policy->user_id)
        <form method="post" action="/my-policy" class="mt-2">
            @csrf @method('DELETE')
            <button class="btn btn-link btn-sm p-0">Use the default policy instead</button>
        </form>
    @endif
</div></div>
@endsection
