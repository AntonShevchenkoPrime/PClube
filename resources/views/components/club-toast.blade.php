@php
    $message = session('success') ?? session('avatar_status');
    $error = (request()->routeIs('management*') || request()->routeIs('games') || request()->routeIs('cabinet'))
        ? $errors->first() : null;
@endphp
@if ($message || $error)
    <div class="club-toast {{ $error ? 'club-toast-error' : '' }}" role="{{ $error ? 'alert' : 'status' }}">
        <span>{{ $error ?: $message }}</span>
        <button type="button" aria-label="Закрыть уведомление" onclick="this.parentElement.remove()">×</button>
    </div>
@endif
