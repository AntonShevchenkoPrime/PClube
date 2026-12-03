<section id="member-history" data-live-section aria-labelledby="member-history-title">
    <div class="member-section-heading">
        <h2 id="member-history-title">История бронирований</h2>
        <form method="get" action="{{ route('cabinet') }}">
            <input type="hidden" name="tab" value="history">
            <label>
                <span class="sr-only">Показать операции</span>
                <select name="filter" onchange="this.form.submit()">
                    <option value="all" @selected($history === 'all')>Все операции</option>
                    <option value="paid" @selected($history === 'paid')>Только оплаченные</option>
                </select>
            </label>
            <noscript><button class="club-button" type="submit">Показать</button></noscript>
        </form>
    </div>
    <div class="club-panel member-history club-table-wrap">
        <table class="club-table member-table">
            <thead><tr><th>Номер</th><th>Дата и время</th><th>Зона / место</th><th>Сумма</th><th>Статус</th><th><span class="sr-only">Действия</span></th></tr></thead>
            <tbody>
                @forelse ($myBookings as $booking)
                    <tr>
                        <td><strong>{{ $booking->number() }}</strong></td>
                        <td>{{ $booking->sessionLabel() }}</td>
                        <td>{{ $booking->hall }} · {{ $booking->seatCode() }}</td>
                        <td><strong>{{ $money($booking->amount) }}</strong>@if ($booking->paid_amount)<small>Оплачено {{ $money($booking->paid_amount) }}</small>@endif</td>
                        <td><x-member-booking-status :booking="$booking" /></td>
                        <td><a class="member-detail-link" href="{{ route('cabinet', ['tab' => 'history', 'filter' => $history, 'page' => $myBookings->currentPage(), 'booking' => $booking->id]) }}" aria-label="Подробнее о {{ $booking->number() }}">Подробнее →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="member-empty club-muted">{{ $history === 'paid' ? 'Оплаченных броней пока нет.' : 'У вас пока нет броней.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <x-club-pages :pages="$myBookings" />
</section>
@if ($selected)
    @php($returnUrl = route('cabinet', ['tab' => 'history', 'filter' => $history, 'page' => $myBookings->currentPage()]))
    <dialog id="member-booking-details" class="club-dialog" aria-labelledby="member-booking-title">
        <div class="club-dialog-heading">
            <h2 id="member-booking-title">Бронь {{ $selected->number() }}</h2>
            <a class="club-button" href="{{ $returnUrl }}" aria-label="Закрыть"><x-club-icon name="close" /></a>
        </div>
        <dl class="member-booking-details">
            @if ($selected->game_name)<div><dt>Игра</dt><dd>{{ $selected->game_name }}</dd></div>@endif
            <div><dt>Дата и время</dt><dd>{{ $selected->sessionLabel() }}</dd></div>
            <div><dt>Зал и место</dt><dd>{{ $selected->hall }} · {{ $selected->seatCode() }}</dd></div>
            <div><dt>Стоимость</dt><dd>{{ $money($selected->amount) }}</dd></div>
            @if ($selected->bundle_amount)
                <div><dt>Геймерский набор в составе брони</dt><dd>{{ $money($selected->bundle_amount) }}</dd></div>
            @endif
            <div><dt>Способ оплаты</dt><dd>{{ $selected->paymentLabel() }}</dd></div>
            <div><dt>Оплачено</dt><dd>{{ $money($selected->paid_amount) }}</dd></div>
            <div><dt>Статус</dt><dd><x-member-booking-status :booking="$selected" /></dd></div>
        </dl>
        @if ($selected->starts_at->isFuture())
            <a class="club-button" href="{{ route('halls', ['platform' => $selected->platform, 'type' => \App\Services\HallLayout::typeOf($selected->platform, $selected->seat), 'seat' => $selected->seat, 'starts_at' => $selected->starts_at->setTimezone(config('booking.timezone'))->format('Y-m-d\TH:i'), 'duration' => $selected->duration]) }}#seat-details">Посмотреть место на схеме</a>
        @endif
    </dialog>
    <script>
        const memberBookingDetails = document.getElementById('member-booking-details');
        memberBookingDetails.showModal();
        memberBookingDetails.addEventListener('cancel', (event) => {
            event.preventDefault();
            window.location.assign(@json($returnUrl));
        });
    </script>
@endif
