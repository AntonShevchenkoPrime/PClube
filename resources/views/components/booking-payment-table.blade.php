@props(['bookings', 'staff' => false])
<div class="club-panel member-history club-table-wrap">
    <table class="club-table member-table">
        <thead><tr><th>Бронь</th>@if ($staff)<th>Клиент</th>@endif<th>Дата оплаты</th><th>Способ</th><th>Оплачено</th></tr></thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td><strong>{{ $booking->number() }}</strong></td>
                    @if ($staff)<td>{{ $booking->client_name }}</td>@endif
                    <td>{{ $booking->paid_at?->setTimezone(config('booking.timezone'))->format('d.m.Y · H:i') ?? '—' }}</td>
                    <td>{{ $booking->paymentLabel() }}</td>
                    <td><strong>{{ number_format($booking->paid_amount, 0, ',', ' ') }} ₽</strong></td>
                </tr>
            @empty
                <tr><td colspan="{{ $staff ? 5 : 4 }}" class="member-empty club-muted">Оплаченных броней пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<x-club-pages :pages="$bookings" />
