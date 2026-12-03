<section class="club-panel booking-toolbar">
    <form method="get" action="{{ route('management') }}" class="club-actions club-form booking-search">
        <input type="hidden" name="tab" value="bookings">
        <input type="hidden" name="status" value="{{ $status }}">
        <label><span class="sr-only">Поиск брони</span><input name="q" value="{{ $search }}" maxlength="100" placeholder="Номер, клиент, телефон или зал"></label>
        <button class="club-button" type="submit">Найти</button>
    </form>
    <nav class="club-actions" aria-label="Статус брони">
        @foreach (['' => 'Все'] + \App\Models\Booking::STATUSES as $key => $label)
            <a class="club-button {{ $key === $status ? 'booking-filter-active' : '' }}" href="{{ route('management', ['tab' => 'bookings', 'status' => $key, 'q' => $search]) }}" @if ($key === $status) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <a class="club-button club-button-primary" href="{{ route('management.bookings.create') }}">Новая бронь <x-club-icon name="plus" /></a>
</section>
<div id="management-bookings-live" data-live-section>
<x-club-metrics :values="$bookingMetrics" />
<section class="club-panel booking-list">
    @include('management.booking-table', ['items' => $bookings])
    <x-club-pages :pages="$bookings" />
</section>
</div>
