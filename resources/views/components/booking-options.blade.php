@props(['platforms', 'platform' => null, 'duration' => 60])
<div class="club-form-grid" data-booking-options>
    <label>Платформа
        <select name="platform" required>
            @foreach ($platforms as $key => $option)
                <option value="{{ $key }}" data-rate="{{ $option['hourly'] }}" @selected(old('platform', $platform) === $key)>{{ $key }} · {{ $option['hall'] }}</option>
            @endforeach
        </select>
    </label>
    <label>Длительность
        <select name="duration" required>
            @foreach (config('booking.durations') as $minutes => $label)
                <option value="{{ $minutes }}" @selected((int) old('duration', $duration) === $minutes)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <p class="booking-quote">Стоимость <output aria-live="polite"></output></p>
</div>

@once
    @push('club-scripts')
        <script>
            for (const options of document.querySelectorAll('[data-booking-options]')) {
                const platform = options.querySelector('[name="platform"]');
                const duration = options.querySelector('[name="duration"]');
                const total = options.querySelector('output');
                const update = () => {
                    const rate = Number(platform.selectedOptions[0].dataset.rate);
                    total.textContent = new Intl.NumberFormat('ru-RU').format(rate * Number(duration.value) / 60) + ' ₽';
                };
                options.addEventListener('change', update);
                update();
            }
        </script>
    @endpush
@endonce
