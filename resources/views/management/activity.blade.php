@if ($activity->isEmpty())
    <p class="club-muted">Изменений игр пока нет.</p>
@else
    <div class="club-table-wrap"><table class="club-table">
        <thead><tr><th>Дата и время</th><th>Игра</th><th>Действие</th><th>Сотрудник</th></tr></thead>
        <tbody>
            @foreach ($activity as $entry)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('d.m.Y H:i') }}</td><td>{{ $entry->game }}</td><td>{{ $entry->action }}</td><td>{{ $entry->actor }}</td></tr>
            @endforeach
        </tbody>
    </table></div>
@endif
