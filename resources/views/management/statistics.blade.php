<div id="management-statistics-live" data-live-section>
<section class="club-panel booking-toolbar">
    <div><p class="club-brand">Аналитика арены</p><h2>Выручка и эффективность</h2></div>
    <nav class="club-actions" aria-label="Период статистики">
        @foreach ($periods as $days => $label)
            <a class="club-button {{ $period === $days ? 'booking-filter-active' : '' }}" href="{{ route('management', ['tab' => 'statistics', 'period' => $days, 'direction' => $direction]) }}" @if ($period === $days) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</section>
<x-club-metrics :values="$metrics" />
<div class="booking-panels">
    <section class="club-panel">
        <h2>Динамика выручки</h2><p class="club-muted">По датам, когда сотрудник отметил оплату</p>
        <x-club-chart :series="$series" suffix=" ₽" :accent="true" />
    </section>
    <section class="club-panel booking-highlight">
        <p class="club-brand">Лидер по выручке</p>
        @if ($rows->first() && $rows->first()['revenue'] > 0)
            <h2>{{ $rows->first()['label'] }}</h2>
            <strong>{{ number_format($rows->first()['revenue'], 0, ',', ' ') }} ₽</strong>
        @else
            <p class="club-muted">За этот период по выбранному направлению оплат пока нет.</p>
        @endif
    </section>
</div>
<section class="club-panel booking-list">
    <div class="club-panel-heading">
        <div><h2>Эффективность направлений</h2><p class="club-muted">Учтённая выручка, число сеансов и забронированные часы</p></div>
        <nav class="club-actions" aria-label="Направление">
            @foreach ($directions as $key => $label)
                <a class="club-button {{ $direction === $key ? 'booking-filter-active' : '' }}" href="{{ route('management', ['tab' => 'statistics', 'period' => $period, 'direction' => $key]) }}" @if ($direction === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    <div class="club-table-wrap"><table class="club-table booking-table">
        <thead><tr><th>Направление</th><th>Выручка</th><th>Сеансы</th><th>Забронировано, ч</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['revenue'], 0, ',', ' ') }} ₽</td><td>{{ $row['count'] }}</td><td>{{ str_replace('.', ',', (string) $row['hours']) }}</td></tr>
            @empty
                <tr><td colspan="4" class="club-muted">{{ $direction === 'services' ? 'Учёт дополнительных услуг пока не подключён.' : 'За этот период сеансов и оплат пока нет.' }}</td></tr>
            @endforelse
        </tbody>
    </table></div>
</section>
</div>
