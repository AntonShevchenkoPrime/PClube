@extends('layouts.app')

@section('content')
<div class="club-center">
    <h1 class="club-title">Бронирование</h1>
    <section class="club-panel">
        <h2>{{ $game?->name ?? 'Забронировать игровое место' }}</h2>
        @php($platformOptions = $game ? $game->bookingPlatforms() : config('booking.platforms'))
        @if ($selectedSeat)
            @php($platformOptions = array_intersect_key($platformOptions, [$selectedPlatform => true]))
            <p class="club-muted">{{ \App\Services\HallLayout::name($selectedPlatform, \App\Services\HallLayout::typeOf($selectedPlatform, $selectedSeat)) }} · {{ \App\Services\HallLayout::code($selectedPlatform, $selectedSeat) }}</p>
        @endif
        <form class="club-form" method="post" action="{{ route('booking.store') }}">
            @csrf
            @if ($selectedSeat) <input type="hidden" name="seat" value="{{ $selectedSeat }}"> @endif
            @if ($game) <input type="hidden" name="game_id" value="{{ $game->id }}"> @endif
            @if ($errors->any()) <p class="club-error" role="alert">{{ $errors->first() }}</p> @endif
            <x-booking-options :platforms="$platformOptions" :platform="$selectedPlatform" :duration="$selectedDuration" />
            <label>Начало сеанса (по времени клуба)
                <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $selectedStart) }}" step="1800" min="{{ \App\Models\Booking::clubNow()->format('Y-m-d') }}T00:00" required>
            </label>
            <x-booking-payment />
            <p class="club-muted">@if (!$selectedSeat) Место назначается автоматически. @endif Бронь появится в профиле со статусом «Ожидает».</p>
            <div class="club-actions">
                <button class="club-button club-button-primary" type="submit">Создать бронь</button>
                @if ($selectedSeat)
                    <button class="club-button" type="submit" formaction="{{ route('cart.seat.store') }}">В корзину</button>
                @endif
            </div>
        </form>
    </section>
</div>
@endsection
