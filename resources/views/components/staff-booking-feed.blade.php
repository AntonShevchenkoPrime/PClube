@props(['bookings'])
<ul class="member-notification-list">
    @forelse ($bookings as $booking)
        <li class="member-notification">
            <span class="member-notification-icon"><x-club-icon name="bookings" /></span>
            <div class="member-notification-text">
                <a class="member-detail-link" href="{{ route('management.bookings.edit', $booking) }}">Бронь {{ $booking->number() }} · {{ $booking->client_name }}</a>
                <time datetime="{{ $booking->starts_at->toAtomString() }}">{{ $booking->sessionLabel() }}</time>
                <small>{{ $booking->hall }} · {{ $booking->seatCode() }}</small>
            </div>
            <x-booking-status :booking="$booking" />
        </li>
    @empty
        <li class="member-empty club-muted">Клиентских броней пока нет.</li>
    @endforelse
</ul>
