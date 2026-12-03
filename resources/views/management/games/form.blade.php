@extends('layouts.app')

@section('content')
<x-management-shell tab="games">
    <section class="club-panel">
        <h2>{{ $game->exists ? 'Редактировать игру' : 'Добавить игру' }}</h2>
        <x-game-form :game="$game" />
    </section>
</x-management-shell>
@endsection
