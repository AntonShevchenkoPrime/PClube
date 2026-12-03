@extends('layouts.app')

@section('content')
<div class="club-center booking-cart">
    <h1 class="club-title">Корзина</h1>
    <div class="club-panel">
        @if ($errors->any()) <p class="club-error" role="alert">{{ $errors->first() }}</p> @endif
        @if ($draft || $bundle)
            <ul class="club-game-list">
                @if ($draft)
                    <li class="club-game-row">
                        <div>
                            <strong>{{ \App\Services\HallLayout::code($draft['platform'], (int) $draft['seat']) }} · {{ $game?->name ?? 'Игровое место' }}</strong>
                            <p class="club-muted">{{ \App\Services\HallLayout::name($draft['platform'], \App\Services\HallLayout::typeOf($draft['platform'], (int) $draft['seat'])) }} · {{ str_replace('T', ' · ', $draft['starts_at']) }} · {{ config('booking.durations')[$draft['duration']] }}</p>
                        </div>
                        <div class="club-actions">
                            <strong>{{ number_format($seatAmount, 0, ',', ' ') }} ₽</strong>
                            <form method="post" action="{{ route('cart.seat.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button class="club-button club-button-danger" type="submit">Удалить место</button>
                            </form>
                        </div>
                    </li>
                @endif
                @if ($bundle)
                    <li class="club-game-row">
                        <div><strong>Геймерский набор</strong><p class="club-muted">Напиток и снек</p></div>
                        <div class="club-actions">
                            <strong>{{ $bundleAmount }} ₽</strong>
                            <form method="post" action="{{ route('cart.bundle') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="include_bundle" value="0">
                                <button class="club-button club-button-danger" type="submit">Удалить набор</button>
                            </form>
                        </div>
                    </li>
                @endif
            </ul>
        @else
            <h2>Корзина пуста</h2>
            <p class="club-muted">Выберите игровое место или начните бронирование из каталога игр.</p>
        @endif

        @if ($draft && !$bundle)
            <form method="post" class="booking-preview-next" action="{{ route('cart.bundle') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="include_bundle" value="1">
                <button class="club-button" type="submit">Добавить геймерский набор · {{ $bundleAmount }} ₽</button>
            </form>
        @endif

        @if ($draft && (!isset($draft['game_id']) || $game))
            <form class="club-form" method="post" action="{{ route('booking.store') }}">
                @csrf
                <input type="hidden" name="from_cart" value="1">
                <x-booking-payment :method="$draft['payment_method'] ?? null" />
                <p class="booking-quote">Итого <strong>{{ number_format($seatAmount + ($bundle ? $bundleAmount : 0), 0, ',', ' ') }} ₽</strong></p>
                <div><button class="club-button club-button-primary" type="submit">Оформить бронь</button></div>
            </form>
            <p class="club-muted booking-preview-next">Место закрепляется после оформления брони.</p>
        @elseif ($draft)
            <p class="club-muted booking-preview-next">Выбранная игра больше недоступна. Выберите другое место или игру.</p>
        @elseif ($bundle)
            <p class="club-muted booking-preview-next">Чтобы оформить набор, сначала добавьте игровое место.</p>
        @endif

        <div class="club-actions booking-preview-next">
            <a class="club-button {{ $draft ? '' : 'club-button-primary' }}" href="{{ route('booking') }}">Выбрать место</a>
            <a class="club-button" href="{{ route('games') }}">Каталог игр</a>
        </div>
    </div>
</div>
@endsection
