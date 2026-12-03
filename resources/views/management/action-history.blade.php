<section class="club-panel">
    <div class="club-panel-heading">
        <div><h2>История действий</h2><p class="club-muted">Изменения бронирований, игр, смен, кассы и сотрудников</p></div>
        <form class="club-form operation-form" method="get" action="{{ route('management') }}">
            <input type="hidden" name="tab" value="history">
            <label>Раздел
                <select name="category">
                    <option value="">Все действия</option>
                    @foreach (['Бронирования','Игры','Смены','Средства','Сотрудники'] as $option)
                        <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="club-button">Показать</button>
        </form>
    </div>
    <div id="club-actions-log" data-live-section>
        <div class="club-table-wrap"><table class="club-table booking-table">
            <thead><tr><th>Дата и время</th><th>Кто выполнил</th><th>Раздел</th><th>Объект</th><th>Действие</th></tr></thead>
            <tbody>
                @forelse ($activity as $entry)
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->setTimezone(config('booking.timezone'))->format('d.m.Y H:i') }}</td><td>{{ $entry->actor }}</td><td>{{ $entry->section }}</td><td>{{ $entry->subject }}</td><td><strong>{{ $entry->action }}</strong></td></tr>
                @empty
                    <tr><td colspan="5" class="club-muted">Действий пока нет.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <x-club-pages :pages="$activity" />
    </div>
</section>
