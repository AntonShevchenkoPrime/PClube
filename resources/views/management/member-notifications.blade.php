@extends('layouts.app')

@section('content')
<x-management-shell tab="users">
    <section class="club-panel">
        <div class="club-panel-heading"><h2>Уведомления · {{ $member->name }}</h2><a class="club-button" href="{{ route('management', ['tab' => 'users']) }}">К пользователям</a></div>
        <x-member-notification-list :notifications="$notifications" />
        <x-club-pages :pages="$notifications" />
    </section>
</x-management-shell>
@endsection
