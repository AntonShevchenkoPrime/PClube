<div class="club-table-wrap booking-table-wrap"><table class="club-table booking-table">
    <thead><tr><th>Бронь / клиент</th><th>Сеанс</th><th>Место</th><th>Оплата</th><th>Статус</th><th><span class="sr-only">Действия</span></th></tr></thead>
    <tbody>
        @forelse ($items as $item)
            <tr>
                <td><strong>{{ $item->number() }}</strong><small>{{ $item->client_name }}{{ $item->phone ? ' · '.$item->phone : '' }}</small></td>
                <td><strong>{{ $item->sessionLabel() }}</strong><small>{{ $item->game_name ?? $item->platform }}</small></td>
                <td><strong>{{ $item->seatCode() }}</strong><small>{{ $item->hall }}</small></td>
                <td><strong>{{ number_format($item->amount, 0, ',', ' ') }} ₽</strong><small>{{ $item->paymentLabel() }}</small><small>{{ $item->paid_amount ? 'Учтено '.number_format($item->paid_amount, 0, ',', ' ').' ₽' : 'Оплата не учтена' }}</small></td>
                <td><x-booking-status :booking="$item" /></td>
                <td><div class="club-actions"><x-booking-confirm-button :booking="$item" /><a class="club-button" href="{{ route('management.bookings.edit', $item) }}" aria-label="Редактировать {{ $item->number() }}" title="Редактировать бронь"><x-club-icon name="edit" /></a></div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="club-muted">Брони не найдены.</td></tr>
        @endforelse
    </tbody>
</table></div>
