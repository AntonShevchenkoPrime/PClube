@props(['booking'])
@if ($booking && $booking->status !== 'cancelled')
    <div class="club-actions">
        @if ($booking->status === 'pending')
            <form method="post" action="{{ route('management.bookings.confirm', $booking) }}">
                @csrf
                @method('PATCH')
                <button class="club-button club-button-primary" type="submit">Подтвердить бронь</button>
            </form>
        @endif
        <details class="booking-cancel">
            <summary class="club-button club-button-danger">Отменить бронь</summary>
            <form method="post" action="{{ route('management.bookings.cancel', $booking) }}">
                @csrf
                @method('PATCH')
                <p class="club-muted">Место освободится. Отмена не оформляет возврат.</p>
                <button class="club-button club-button-danger" type="submit">Подтвердить отмену</button>
            </form>
        </details>
    </div>
@endif
