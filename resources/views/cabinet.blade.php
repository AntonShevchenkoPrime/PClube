@extends('layouts.app')

@section('content')
@php
    $tabs = ['history' => 'История бронирований', 'payments' => 'История платежей', 'notifications' => 'Уведомления', 'settings' => 'Настройки профиля', 'statistics' => 'Статистика'];
    $money = fn ($amount) => number_format($amount, 0, ',', ' ').' ₽';
    $hours = fn ($minutes) => str_replace('.', ',', (string) round($minutes / 60, 1)).' ч';
@endphp
<div class="member-cabinet">
    <section class="club-panel member-header" aria-labelledby="member-name">
        <div class="member-avatar-wrap">
            <div class="member-avatar"><x-profile-avatar :user="$user" /></div>
            <a class="member-avatar-add" href="{{ route('cabinet', ['tab' => 'settings']) }}#profile-photo" aria-label="Изменить фото"><x-club-icon name="plus" /></a>
        </div>
        <div class="member-identity">
            <div class="club-brand">Участник PClube</div>
            <h1 id="member-name">{{ $user->name }}</h1>
            <p class="club-muted">{{ $user->email }} @if($user->phone) · {{ $user->phone }} @endif</p>
        </div>
        <div class="member-balance">
            <span class="club-muted">Бонусный баланс</span>
            <strong>{{ number_format($user->bonus_balance, 0, ',', ' ') }} <small>бонусов</small></strong>
        </div>

    </section>

    <div id="member-metrics" data-live-section class="member-metrics" aria-label="Игровые показатели">
        @foreach ([
            ['Бронирования', (string) $totalBookings, 'bookings', 'history'],
            ['В игре', $hours($totalMinutes), 'clock', 'statistics'],
            ['Любимая платформа', $platformMinutes->keys()->first() ?? '—', 'games', 'statistics'],
            ['Любимая игра', $favoriteGame ?? '—', 'games', 'settings'],
            ['Всего оплачено', $money($totalPaid), 'statistics', 'operations'],
        ] as [$label, $value, $icon, $target])
            <a class="club-panel member-metric" href="{{ route('cabinet', ['tab' => $target]) }}">
                <span class="club-game-icon"><x-club-icon :name="$icon" /></span>
                <span class="club-muted">{{ $label }}</span>
                <strong>{{ $value }}</strong>
            </a>
        @endforeach
    </div>

    <nav id="member-cabinet-tabs" data-live-section class="member-tabs" aria-label="Разделы кабинета">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('cabinet', ['tab' => $key]) }}" @if ($key === $tab) aria-current="page" @endif>
                {{ $label }}
                @if ($key === 'notifications' && $notificationCount)
                    <span class="member-count">{{ $notificationCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @switch($tab)
        @case('history')
            @include('member.history')
            @break
        @case('payments')
            <section id="member-payments" data-live-section aria-label="История платежей">
                <div class="member-section-heading"><h2>История платежей</h2></div>
                <x-booking-payment-table :bookings="$payments" />
            </section>
            @break
        @case('statistics')
            @include('member.statistics')
            @break
        @case('settings')
            @include('member.settings')
            @break
        @case('notifications')
            <section id="member-notifications-live" data-live-section class="club-panel member-notifications" aria-label="Уведомления">
                <x-member-notification-list :notifications="$notifications" />
                <x-club-pages :pages="$notifications" />
            </section>
            @break
    @endswitch
</div>
@endsection
