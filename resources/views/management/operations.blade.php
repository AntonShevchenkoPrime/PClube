<section class="club-panel operations-heading">
    <div class="club-panel-heading"><h2>Операции</h2></div>
    <nav class="club-tabs operation-tabs" aria-label="Виды операций">
        @foreach (['shifts' => 'Операции смены', 'funds' => 'Операции со средствами', 'payments' => 'Оплаты'] as $name => $label)
            <a href="{{ route('management', ['tab' => 'operations', 'section' => $name]) }}" @if ($section === $name) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</section>
@if ($section === 'shifts')
    <section class="club-panel operations-panel">
        @if ($activeShift)
            <div class="club-panel-heading">
                <div><h2>Смена №{{ $activeShift->id }} открыта</h2><p class="club-muted">Открыл: {{ $activeShift->opened_by }} · остаток на открытии {{ number_format($activeShift->opening_amount, 0, ',', ' ') }} ₽</p></div>
                <form class="club-form operation-form" method="post" action="{{ route('management.shifts.close', $activeShift->id) }}">
                    @csrf
                    @method('PATCH')
                    <label>Фактический остаток, ₽<input type="number" name="closing_amount" min="0" max="10000000" step="1" required></label>
                    <button class="club-button" type="submit">Закрыть смену</button>
                </form>
            </div>
        @else
            <div class="club-panel-heading">
                <h2>Открыть смену</h2>
                <form class="club-form operation-form" method="post" action="{{ route('management.shifts.open') }}">
                    @csrf
                    <label>Остаток на открытии, ₽<input type="number" name="opening_amount" value="{{ old('opening_amount', 0) }}" min="0" max="10000000" step="1" required></label>
                    <button class="club-button club-button-primary" type="submit">Открыть смену</button>
                </form>
            </div>
        @endif
    </section>
    <section class="club-panel operations-panel" id="shift-records" data-live-section>
        <h2>История смен</h2>
        <div class="club-table-wrap"><table class="club-table booking-table">
            <thead><tr><th>Смена</th><th>Открыта</th><th>Закрыта</th><th>На открытии</th><th>На закрытии</th></tr></thead>
            <tbody>
                @forelse ($shifts as $shift)
                    <tr><td>№{{ $shift->id }}</td><td>{{ $shift->opened_by }}<small>{{ \Illuminate\Support\Carbon::parse($shift->opened_at)->setTimezone(config('booking.timezone'))->format('d.m.Y H:i') }}</small></td>
                        <td>{{ $shift->closed_by ?? 'Открыта' }} @if($shift->closed_at)<small>{{ \Illuminate\Support\Carbon::parse($shift->closed_at)->setTimezone(config('booking.timezone'))->format('d.m.Y H:i') }}</small>@endif</td>
                        <td>{{ number_format($shift->opening_amount,0,',',' ') }} ₽</td><td>{{ $shift->closing_amount !== null ? number_format($shift->closing_amount,0,',',' ').' ₽' : '—' }}</td></tr>
                @empty
                    <tr><td colspan="5" class="club-muted">Смен пока нет.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <x-club-pages :pages="$shifts" />
    </section>
@elseif ($section === 'funds')
    <section class="club-panel operations-panel">
        <h2>Пополнение кассы</h2>
        @if ($activeShift)
            <p class="club-muted">Смена №{{ $activeShift->id }} · Запись фактического внесения средств</p>
            <form class="club-form operation-form" method="post" action="{{ route('management.funds.top-up') }}">
                @csrf
                <label>Сумма, ₽<input type="number" name="amount" value="{{ old('amount') }}" min="1" max="10000000" step="1" required></label>
                <label>Основание<input name="note" value="{{ old('note') }}" maxlength="255" required></label>
                <button class="club-button club-button-primary" type="submit">Записать пополнение</button>
            </form>
        @else
            <p class="club-muted">Для пополнения откройте смену.</p>
        @endif
    </section>
    <section class="club-panel operations-panel" id="fund-records" data-live-section>
        <h2>История пополнений</h2>
        <div class="club-table-wrap"><table class="club-table booking-table">
            <thead><tr><th>Дата и время</th><th>Смена</th><th>Основание</th><th>Сотрудник</th><th>Сумма</th></tr></thead>
            <tbody>
                @forelse ($funds as $entry)
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->setTimezone(config('booking.timezone'))->format('d.m.Y H:i') }}</td><td>№{{ $entry->shift_id }}</td><td>{{ $entry->note }}</td><td>{{ $entry->actor }}</td><td>+{{ number_format($entry->amount,0,',',' ') }} ₽</td></tr>
                @empty
                    <tr><td colspan="5" class="club-muted">Пополнений пока нет.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <x-club-pages :pages="$funds" />
    </section>
@else
    <section class="operations-panel" id="club-payments" data-live-section aria-label="Оплаты клуба">
        <x-booking-payment-table :bookings="$payments" :staff="true" />
    </section>
@endif
