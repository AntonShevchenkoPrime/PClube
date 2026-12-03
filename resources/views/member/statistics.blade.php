<div class="member-statistics">
    <section class="club-panel" aria-labelledby="member-activity-title">
        <h2 id="member-activity-title">Игровая активность</h2>
        <p class="club-muted">Часы по завершённым сеансам за последние 6 месяцев</p>
        <x-club-chart :series="$series" suffix=" ч" :accent="true" />
    </section>
    <section class="club-panel" aria-labelledby="member-platforms-title">
        <p class="club-brand">Платформы</p>
        <h2 id="member-platforms-title">Ваш игровой профиль</h2>
        <ul class="member-progress-list">
            @foreach (config('booking.platforms') as $platform => $info)
                @php($percent = $totalMinutes ? round(100 * ($platformMinutes[$platform] ?? 0) / $totalMinutes) : 0)
                <li>
                    <div><strong>{{ $platform }}</strong><span class="club-muted">{{ $percent }}% времени</span></div>
                    <progress value="{{ $percent }}" max="100" aria-label="Доля времени на {{ $platform }}"></progress>
                </li>
            @endforeach
        </ul>
    </section>
    @if ($gameMinutes->isNotEmpty())
        <section class="club-panel">
            <h2>Любимые игры по времени</h2>
            <ul class="member-progress-list">
                @foreach ($gameMinutes->take(5) as $game => $minutes)
                    <li><div><strong>{{ $game }}</strong><span class="club-muted">{{ $hours($minutes) }}</span></div></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
