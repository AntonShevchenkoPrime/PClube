@extends('layouts.app')

@section('content')
<x-management-shell tab="bookings">
    <section class="club-panel">
        <h2>{{ $booking ? 'Редактировать '.$booking->number() : 'Новая бронь' }}</h2>
        @if ($booking?->game_name)<p class="club-muted">{{ $booking->game_name }}</p>@endif
        <form class="club-form" method="post" action="{{ $booking ? route('management.bookings.update', $booking) : route('management.bookings.store') }}">
            @csrf
            @if ($booking) @method('PATCH') @endif
            @if ($errors->any()) <p class="club-error" role="alert">{{ $errors->first() }}</p> @endif
            <div class="club-form-grid">
                <label>Имя клиента<input name="client_name" value="{{ old('client_name', $booking?->client_name) }}" maxlength="255" required></label>
                <label>Телефон<input type="tel" name="phone" value="{{ old('phone', $booking?->phone) }}" maxlength="32"></label>
                <label>Начало сеанса (по времени клуба)
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $booking?->starts_at->setTimezone(config('booking.timezone'))->format('Y-m-d\TH:i')) }}" step="1800" required>
                </label>
                <label>Статус
                    <select name="status">
                        @foreach (\App\Models\Booking::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $booking?->status ?? 'pending') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @php($platforms = config('booking.platforms'))
            <x-booking-options :platforms="$booking?->game_name ? array_intersect_key($platforms, [$booking->platform => true]) : $platforms" :platform="$booking?->platform" :duration="$booking?->duration ?? 60" />
            @if ($booking?->bundle_amount)
                <p class="club-muted">Геймерский набор включён в бронь · {{ $booking->bundle_amount }} ₽.</p>
            @endif
            <x-booking-payment :method="$booking?->payment_method" :staff="true" />
            <div class="club-form-grid">
                <label>Как получена оплата
                    <select name="payment_channel">
                        <option value="">Не указан</option>
                        @foreach (\App\Models\Booking::PAYMENT_CHANNELS as $channel => $label)
                            <option value="{{ $channel }}" @selected(old('payment_channel', $booking?->payment_channel) === $channel)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Банк (при необходимости)
                    <input name="payment_bank" maxlength="80" value="{{ old('payment_bank', $booking?->payment_bank) }}" placeholder="Название банка">
                </label>
            </div>
            <input name="paid" type="hidden" value="0">
            <label class="club-check"><input name="paid" type="checkbox" value="1" @checked(old('paid', $booking?->paid_amount > 0))> Оплата получена</label>
            @if ($booking?->paid_amount)
                <p class="club-muted">Учтено {{ number_format($booking->paid_amount, 0, ',', ' ') }} ₽. Изменение длительности не меняет уже учтённую оплату.</p>
            @endif
            <div class="club-actions">
                <button class="club-button club-button-primary" type="submit">{{ $booking ? 'Сохранить изменения' : 'Создать бронь' }}</button>
                <a class="club-button" href="{{ route('management', ['tab' => 'bookings']) }}">Отмена</a>
            </div>
        </form>
        <div class="club-actions booking-preview-next"><x-booking-confirm-button :booking="$booking" /></div>
    </section>
</x-management-shell>
@endsection
