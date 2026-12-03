@props(['tab'])
@php
    $tabs = [
        'overview' => 'Обзор', 'bookings' => 'Бронирование', 'halls' => 'Залы',
        'statistics' => 'Статистика', 'games' => 'Управление играми', 'operations' => 'Операции',
        'history' => 'История действий', 'users' => 'Пользователи', 'system' => 'Статус системы',
    ];
@endphp
<div class="club-center">
    <header>
        <p class="club-brand">{{ auth()->user()->staffRole() === 'admin' ? 'Администрирование системы' : 'Рабочее место менеджера' }}</p>
        <h1 class="club-title">Центр управления</h1>
        <p class="club-muted">Каталог и работа клуба</p>
    </header>
    <nav class="club-tabs" aria-label="Разделы центра управления">
        @foreach ($tabs as $key => $label)
            <a href="{{ $key === 'games' ? route('management.games.index') : route('management', $key === 'overview' ? [] : ['tab' => $key]) }}"
                @if ($tab === $key) aria-current="page" @endif>
                <x-club-icon :name="$key" /> {{ $label }}
            </a>
        @endforeach
    </nav>
    {{ $slot }}
</div>
