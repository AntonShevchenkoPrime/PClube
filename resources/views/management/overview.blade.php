<div id="management-overview-live" data-live-section>
<x-club-metrics :values="$overviewMetrics" />
<section class="club-panel booking-shift">
    <div><p class="club-brand">Центр управления сменой</p><p class="club-muted">Брони на сегодня, ожидающие подтверждения</p></div>
    <a class="club-button" href="{{ route('management', ['tab' => 'bookings', 'status' => 'pending']) }}">{{ $waitingCount }} ожидают →</a>
</section>
<div class="booking-panels">
    <section class="club-panel">
        <h2>Сеансы клуба</h2><p class="club-muted">Начало броней по часам сегодня</p>
        <x-club-chart :series="$overviewSeries" />
    </section>
    <section class="club-panel">
        <h2>Состояние залов</h2><p class="club-muted">Занято мест по броням сейчас</p>
        <ul class="booking-halls">
            @foreach ($overviewHalls as $platform => $hall)
                <li><div><strong>{{ $hall['hall'] }}</strong><small>{{ $hall['occupied'] }} из {{ $hall['places'] }} мест</small></div>
                    <progress value="{{ $hall['occupied'] }}" max="{{ $hall['places'] }}" aria-label="Занято в {{ $hall['hall'] }}"></progress>
                </li>
            @endforeach
        </ul>
    </section>
</div>
<section class="club-panel booking-list">
    <div class="club-panel-heading"><h2>Последние бронирования</h2><a class="club-button" href="{{ route('management', ['tab' => 'bookings']) }}">Все брони →</a></div>
    @include('management.booking-table', ['items' => $recentBookings])
</section>
</div>
