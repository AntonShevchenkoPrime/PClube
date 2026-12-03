@props(['booking'])
@if ($booking->isFinished())
    <span class="booking-badge member-booking-finished">Завершено</span>
@else
    <x-booking-status :booking="$booking" />
@endif
