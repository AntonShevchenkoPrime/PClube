@extends('layouts.app')

@section('content')
<div class="member-cabinet">
    <section class="club-panel">
        <h1 class="club-title">Подтвердите новый адрес</h1>
        <p class="club-muted">После подтверждения для входа будет использоваться {{ $newEmail }}.</p>
        <form class="club-form" method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <div class="club-actions">
                <button class="club-button club-button-primary" type="submit">Подтвердить адрес</button>
                <a class="club-button" href="{{ route('cabinet', ['tab' => 'settings']) }}">Отмена</a>
            </div>
        </form>
    </section>
</div>
@endsection
