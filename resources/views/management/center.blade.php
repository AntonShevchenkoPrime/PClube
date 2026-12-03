@extends('layouts.app')

@section('content')
<x-management-shell :tab="$tab">
    @switch($tab)
        @case('overview')
            @include('management.overview')
            @break
        @case('bookings')
            @include('management.bookings')
            @break
        @case('statistics')
            @include('management.statistics')
            @break
        @case('history')
            @include('management.action-history')
            @break
        @case('users')
            @include('management.people')
            @break
        @case('operations')
            @include('management.operations')
            @break
        @case('system')
            <section class="club-panel"><h2>Статус системы</h2><p class="club-muted">База данных {{ $databaseAvailable ? 'доступна' : 'недоступна' }}.</p></section>
            @break
        @case('halls')
            <section class="club-panel">
                <h2>Залы клуба</h2>
                <ul class="club-game-list">
                    @foreach (config('halls.platforms') as $platform => $room)
                        <li class="club-game-row">
                            <div><strong>{{ \App\Services\HallLayout::name($platform) }}</strong><p class="club-muted">{{ $room['label'] }}</p></div>
                            <div class="club-actions">
                                <a class="club-button" href="{{ route('halls', ['platform' => $platform]) }}">Standard</a>
                                <a class="club-button" href="{{ route('halls', ['platform' => $platform, 'type' => 'vip']) }}">VIP</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
            @break
    @endswitch
</x-management-shell>
@endsection
