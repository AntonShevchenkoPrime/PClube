@php
    $stateLabels = ['free' => 'Свободно', 'busy' => 'Занято', 'disabled' => 'Отключено'];
    $ready = $selected !== null && $states[$selected] === 'free';
@endphp
        <div id="hall-availability" data-live-section data-live-url="{{ route($planRoute, $query + ($context ?? []) + ['seat' => $selected]) }}" class="club-panel hall-panel">
            <header><h3>Схема зала</h3><p class="club-muted">Мест: {{ count($states) }} · Свободно на выбранный сеанс: {{ $freeCount }}</p></header>
            <div class="hall-panel-body">
                <div class="hall-plan-section">
                    @include('components.hall-floor-plan')
                    <ul class="hall-legend" aria-label="Обозначения">
                        @foreach ($stateLabels + ['selected' => 'Выбрано'] as $state => $label)
                            <li><i class="hall-{{ $state }}" aria-hidden="true"></i>{{ $label }}</li>
                        @endforeach
                    </ul>
                </div>

                <aside id="seat-details" tabindex="-1" class="hall-seat-details" aria-label="Детали места">
                    <p class="club-brand">Ваше место</p>
                    @if ($selected !== null)
                        <h3>{{ \App\Services\HallLayout::code($platform, $selected) }}</h3>
                                                <p class="club-muted">{{ $room['label'] }}</p>
                        <p class="hall-station-caption">Оборудование и условия</p>
                        <ul class="hall-station-features">
                            <li>{{ $station['equipment'] ?? 'Точная комплектация уточняется в клубе.' }}</li>
                            @foreach ($station['features'] as $feature)
                                <li>{{ $feature }}</li>
                            @endforeach
                        </ul>
                        <p class="hall-detail-status"><i class="hall-{{ $states[$selected] }}" aria-hidden="true"></i>{{ $stateLabels[$states[$selected]] }}</p>
                        @if ($ready)
                            <a class="club-button club-button-primary" href="{{ route($planRoute === 'booking' ? 'booking.checkout' : 'booking', $query + ($context ?? []) + ['seat' => $selected]) }}">{{ $planRoute === 'booking' ? 'Продолжить' : 'Забронировать' }}</a>
                        @elseif ($states[$selected] === 'disabled')
                            <p class="club-muted">{{ $disabled[$selected] }}</p>
                        @else
                            <p class="club-muted">Выберите другое место или время начала.</p>
                        @endif
                    @else
                        <h3>Выберите место</h3>
                        <p class="club-muted">Нажмите на место на схеме, чтобы увидеть оборудование и доступность.</p>
                    @endif
                </aside>
            </div>
        </div>
