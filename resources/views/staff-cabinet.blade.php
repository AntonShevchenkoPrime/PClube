@extends('layouts.app')

@section('content')
<style>
    /* --- Общие стили для карточек --- */
    .card {
        /* БЫЛО: #141414, СТАЛО: #1a1a1a (светлее, лучше видно на фоне #0d0d0d) */
        background-color: #1a1a1a;
        /* БЫЛО: #222, СТАЛО: #2a2a2a (более заметная рамка) */
        border: 1px solid #44444475;
        border-radius: 16px;
        padding: 24px;
    }

    /* --- Профиль (Верхняя карточка) --- */
    .profile-card {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .profile-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .avatar {
        width: 80px;
        height: 80px;
        /* БЫЛО: сплошной #1e1e1e, СТАЛО: градиент из левого верхнего угла в правый нижний */
        background: linear-gradient(135deg, #444343 0%, #1a1a1a 100%);
        border: 1px solid #444;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: 800;
        color: #fff;
        letter-spacing: 1px;
    }

    .avatar { flex: 0 0 80px; overflow: hidden; }
    .profile-photo-form { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; }
    .profile-photo-info { flex: 1 1 180px; }
    .profile-photo-info h2 { font-size: 16px; }
    .profile-photo-hint { display: block; color: #b6b6b6; font-size: 13px; margin: 6px 0; }
    .profile-photo-upload { display: grid; gap: 10px; min-width: 0; }
    .profile-photo-upload input { width: 100%; }
    .profile-photo-error { color: #ffaaa5; margin-top: 12px; }
    .profile-photo-success { color: #ccff00; margin-top: 12px; }
    .profile-card .settings-btn { text-decoration: none; }
    .profile-text .contacts { overflow-wrap: anywhere; }
    @@media (max-width: 800px) {
        .profile-card { flex-wrap: wrap; gap: 16px; }
        .tabs-nav { flex-wrap: wrap; gap: 12px; }
    }

    .profile-text h1 {
        font-size: 26px;
        font-weight: 800;
        color: #fff;
        margin: 0 0 8px 0;
    }

    .profile-text .level {
        color: #ccff00;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 5px;
    }

    .profile-text .contacts {
        color: #666;
        font-size: 14px;
    }

    .profile-balance {
        text-align: right;
        display: flex;
        align-items: center;
        gap: 30px;
    }

    .balance-info {
        text-align: right;
    }

    .balance-label {
        color: #666;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .balance-value {
        font-size: 28px;
        font-weight: 800;
        color: #fff;
    }

    .balance-value span {
        color: #ccff00;
        font-size: 16px;
    }

    .settings-btn {
        background-color: #4443436d;
        border: 1px solid #444;
        color: #fff;
        padding: 12px 24px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }

    .settings-btn:hover {
        background-color: #2a2a2a;
        border-color: #555;
    }

    /* --- Карточки статистики --- */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        background-color: rgba(204, 255, 0, 0.1);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ccff00;
    }

    .stat-info .label {
        color: #666;
        font-size: 13px;
        margin-bottom: 5px;
    }

    .stat-info .value {
        color: #fff;
        font-size: 22px;
        font-weight: 800;
    }

    /* --- Вкладки (Табы) --- */
    .tabs-nav {
        display: flex;
        gap: 30px;
        border-bottom: 1px solid #333;
        margin-bottom: 20px;
        position: relative;
    }

    .tab-link {
        color: #666;
        text-decoration: none;
        font-weight: 600;
        font-size: 15px;
        padding-bottom: 15px;
        position: relative;
        cursor: pointer;
        transition: color 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .tab-link:hover {
        color: #ccc;
    }

    .tab-link.active {
        color: #fff;
    }

    /* Анимация полоски как в хедере */
    .tab-link::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        width: 100%;
        height: 2px;
        background-color: #ccff00;
        box-shadow: 0 0 10px #ccff00;
        border-radius: 2px 2px 0 0;
        transform: scaleX(0);
        transform-origin: center;
    }

    .tab-link.active::after {
        animation: growLine 0.2s ease-out forwards;
    }

    @keyframes growLine {
        0% { transform: scaleX(0); }
        100% { transform: scaleX(1); }
    }

    /* Бейдж уведомлений */
    .badge-notify {
        background-color: #ff3b30;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* --- Контент вкладок --- */
    .tab-content {
        display: none; /* По умолчанию скрыто */
    }

    .tab-content.active {
        display: block;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(5px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* --- Таблицы --- */
    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        text-align: left;
        color: #555;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        padding: 15px 20px;
        border-bottom: 1px solid #333;
    }

    .data-table td {
        padding: 20px;
        border-bottom: 1px solid #333;
        color: #ccc;
        font-size: 14px;
    }

    .data-table tr:last-child td {
        border-bottom: none;
    }

    .data-table tr:hover td {
        /* БЫЛО: #1a1a1a, СТАЛО: #252525 (чуть светлее нового фона карточки) */
        background-color: #252525;
    }

    .data-table .primary-text {
        color: #fff;
        font-weight: 600;
    }

    /* Статусы */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background-color: currentColor;
    }

    .status-green { color: #ccff00; background-color: rgba(204, 255, 0, 0.1); }
    .status-red { color: #ff453a; background-color: rgba(255, 69, 58, 0.1); }
    .status-orange { color: #ff9f0a; background-color: rgba(255, 159, 10, 0.1); }
    .status-blue { color: #0a84ff; background-color: rgba(10, 132, 255, 0.1); }
    .status-gray { color: #888; background-color: rgba(255, 255, 255, 0.05); }

    /* --- Уведомления --- */
    .notification-item {
        display: flex;
        align-items: flex-start;
        gap: 20px;
        padding: 20px;
        border-bottom: 1px solid #333;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notify-icon {
        width: 40px;
        height: 40px;
        background-color: #1e1e1e;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #888;
        flex-shrink: 0;
    }

    .notification-item.unread .notify-icon {
        background-color: rgba(204, 255, 0, 0.1);
        color: #ccff00;
    }

    .notify-content .title {
        color: #fff;
        font-weight: 600;
        font-size: 15px;
        margin-bottom: 5px;
    }

    .notification-item:not(.unread) .title {
        color: #fff;
        font-weight: 500;
    }

    .notify-content .time {
        color: #555;
        font-size: 13px;
    }

</style>

<!-- ======================= ПРОФИЛЬ ======================= -->
<div class="card profile-card">
    <div class="profile-info">
        <div class="avatar"><x-profile-avatar :user="auth()->user()" /></div>
        <div class="profile-text">
            <div class="level">УРОВЕНЬ 12</div>
            <h1>{{ auth()->user()->name }}</h1>
            <div class="contacts">{{ auth()->user()->email }}</div>
        </div>
    </div>
    <div class="profile-balance">
        <div class="balance-info">
            <div class="balance-label">Бонусный баланс</div>
            <div class="balance-value">1240 <span>XP</span></div>
        </div>

    </div>
</div>

<div id="staff-cabinet-summary" data-live-section>
    <x-club-metrics :values="[
        'Брони клуба' => $clubBookingCount,
        'Ожидают подтверждения' => $pendingCount,
        'Оплачено' => number_format($totalPaid, 0, ',', ' ').' ₽',
    ]" :links="['Оплачено' => route('management', ['tab' => 'operations', 'section' => 'payments'])]" />
</div>

<nav class="member-tabs" aria-label="Разделы профиля сотрудника">
    @foreach (['history' => 'История бронирований', 'payments' => 'История платежей', 'notifications' => 'Уведомления', 'settings' => 'Настройки профиля'] as $name => $label)
        <a href="{{ route('cabinet', ['tab' => $name]) }}" @if ($tab === $name) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

@if ($tab === 'settings')
<div>
    <div class="card">
        <x-profile-photo-form :user="auth()->user()" />
    </div>
</div>

@else
    <section id="staff-cabinet-history" data-live-section class="club-panel" aria-label="Данные клуба">
        @switch($tab)
            @case('history')
                <h2>История бронирований клуба</h2>
                @include('management.booking-table', ['items' => $clubBookings])
                <x-club-pages :pages="$clubBookings" />
                @break
            @case('payments')
                <h2>История платежей клуба</h2>
                <x-booking-payment-table :bookings="$payments" :staff="true" />
                @break
            @case('notifications')
                <h2>Бронирования клиентов</h2>
                <x-staff-booking-feed :bookings="$recent" />
                <x-club-pages :pages="$recent" />
                @break
        @endswitch
    </section>
@endif
@endsection
