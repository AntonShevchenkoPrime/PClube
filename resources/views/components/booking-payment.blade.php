@props(['method' => null, 'staff' => false])
@php
    $selected = old('payment_method', $method ?? ($staff ? '' : 'club'));
    $methods = [
        'club' => ['Оплата в клубе', 'Оплатите на ресепшене перед сеансом.', 'halls'],
        'card_demo' => ['Картой на сайте', 'Демо: без реквизитов и списания денег.', 'card'],
    ];
    if ($staff) {
        $methods[''] = ['Не указан', 'Способ оплаты пока не выбран.', 'operations'];
    }
@endphp
<fieldset class="booking-payment">
    <legend>Способ оплаты</legend>
    <div class="booking-payment-options">
        @foreach ($methods as $value => [$label, $description, $icon])
            <label class="booking-payment-option">
                <input class="sr-only" type="radio" name="payment_method" value="{{ $value }}" @checked((string) $selected === $value) @unless ($staff) required @endunless>
                <span class="booking-payment-icon"><x-club-icon :name="$icon" /></span>
                <span class="booking-payment-copy"><strong>{{ $label }}</strong><small>{{ $description }}</small></span>
                <span class="booking-payment-selected" aria-hidden="true">✓</span>
            </label>
        @endforeach
    </div>
    @unless ($staff)
        <p class="club-muted">После оформления бронь ожидает подтверждения сотрудником.</p>
    @endunless
</fieldset>
