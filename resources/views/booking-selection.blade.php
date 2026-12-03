@extends('layouts.app')

@section('content')
@php
    $step = $plan ? 3 : ($platform ? 2 : 1);
    $routeType = $type && $platform ? ['platform' => $platform, 'type' => $type] : [];
    $back = $plan ? $context + ['platform' => $platform] : $context;
@endphp
<div class="booking-wizard">
    <div class="booking-wizard-heading">
        <div>
            <p class="club-brand">Бронирование</p>
            <h1 class="club-title">{{ [1 => 'Выберите платформу', 2 => 'Выберите зал', 3 => 'Выберите место'][$step] }}</h1>
            @if ($game)<p class="club-muted">{{ $game->name }}</p>@endif
        </div>
        <ol class="booking-steps" aria-label="Шаги бронирования">
            @foreach (['Платформа', 'Зал', 'Место'] as $label)
                <li @if ($loop->iteration === $step) aria-current="step" @endif>
                    <span @class(['booking-step-dot', 'booking-step-active' => $loop->iteration <= $step])>{{ $loop->iteration < $step ? '✓' : $loop->iteration }}</span> {{ $label }}
                </li>
            @endforeach
        </ol>
    </div>

    @unless ($plan)
        <section class="club-panel">
            @if ($platform)<a class="member-detail-link" href="{{ route('booking', $context) }}">← Сменить платформу</a>@endif
            <div class="booking-choice-grid {{ $platform ? 'booking-room-grid' : '' }}">
                @if ($platform)
                    @foreach (['standard' => 'Standard', 'vip' => 'VIP'] as $key => $label)
                        @php($name = \App\Services\HallLayout::name($platform, $key))
                        <a class="booking-choice booking-room-choice" href="{{ route('booking', $context + ['platform' => $platform, 'type' => $key]) }}">
                            <img src="{{ asset('images/'.($key === 'vip' ? 'pclube-hero.png' : config("halls.platforms.{$platform}.image"))) }}" alt="">
                            <span class="booking-choice-copy"><span class="hall-type">{{ $label }}</span><strong>{{ $name }}</strong>
                                <small>{{ count(\App\Services\HallLayout::seats($platform, $key)) }} мест · {{ config("booking.platforms.{$platform}.hourly") }} ₽/час</small></span>
                        </a>
                    @endforeach
                @else
                    @foreach ($available as $key => $room)
                        <a class="booking-choice" href="{{ route('booking', $context + ['platform' => $key]) }}">
                            <span class="club-game-icon"><x-club-icon :name="config('halls.platforms.'.$key.'.icon')" /></span>
                            <strong>{{ $key === 'PS5' ? 'Консоли' : $key }}</strong>
                            <small>{{ config('halls.platforms.'.$key.'.label') }}</small>
                            <span class="member-detail-link">Выбрать →</span>
                        </a>
                    @endforeach
                @endif
            </div>
        </section>

        <div class="booking-preview-heading">
            <h2>Схемы залов</h2>
            @unless ($platform)
                <nav class="club-actions" aria-label="Тип схемы">
                    @foreach (['standard' => 'Standard', 'vip' => 'VIP'] as $key => $label)
                        <a class="club-button {{ $previewType === $key ? 'booking-filter-active' : '' }}" href="{{ route('booking', $context + ['preview_type' => $key]) }}">{{ $label }}</a>
                    @endforeach
                </nav>
            @endunless
        </div>
        <div class="booking-choice-grid {{ $platform ? 'booking-room-grid' : '' }}">
            @foreach ($previews as $item)
                <article class="club-panel booking-preview">
                    <div class="club-panel-heading"><strong>{{ $item['name'] }}</strong><span class="club-muted">{{ count($item['states']) }} мест</span></div>
                    @include('components.hall-floor-plan', $item + ['staticPreview' => true])
                    <a class="member-detail-link" href="{{ route('booking', $context + array_filter(['platform' => $platform, 'preview_platform' => $item['platform'], 'preview_type' => $item['type']])) }}">Рассмотреть ↗</a>
                </article>
            @endforeach
        </div>
    @else
        <a class="member-detail-link" href="{{ route('booking', $back) }}">← Сменить зал</a>
        <form class="club-panel club-form hall-filters" method="get" action="{{ route('booking') }}">
            @foreach (($context + $routeType) as $key => $value)
                @if ($key !== 'duration')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            @if ($plan['selected'])<input type="hidden" name="seat" value="{{ $plan['selected'] }}">@endif
            <label>Начало сеанса<input type="datetime-local" name="starts_at" value="{{ $plan['query']['starts_at'] }}" step="1800" min="{{ $plan['earliestDay'] }}" required></label>
            <label>Длительность
                <select name="duration">
                    @foreach (config('booking.durations') as $minutes => $label)
                        <option value="{{ $minutes }}" @selected($plan['query']['duration'] === $minutes)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="club-button">Показать места</button>
        </form>
        <div class="hall-room-heading"><h2>{{ $plan['name'] }}</h2><p class="hall-price">{{ $plan['hourly'] }} ₽ / час</p></div>
        @include('components.hall-panel', $plan + ['planRoute' => 'booking'])
    @endunless

    @if ($preview)
        @php($returnUrl = route('booking', $context + array_filter(['platform' => $platform, 'preview_type' => $previewType])))
        <dialog id="booking-plan-preview" class="club-dialog booking-plan-dialog" aria-labelledby="booking-plan-title">
            <div class="club-dialog-heading">
                <h2 id="booking-plan-title">{{ $preview['name'] }}</h2>
                <a class="club-button" href="{{ $returnUrl }}" aria-label="Закрыть"><x-club-icon name="close"/></a>
            </div>
            @include('components.hall-floor-plan', $preview + ['staticPreview' => true])
            <div class="booking-preview-next"><a class="club-button club-button-primary" href="{{ route('booking', $context + ['platform' => $preview['platform'], 'type' => $preview['type']]) }}">Выбрать зал</a></div>
        </dialog>
        <script>
            const bookingPlanPreview = document.getElementById('booking-plan-preview');
            bookingPlanPreview.showModal();
            bookingPlanPreview.addEventListener('cancel', (event) => {
                event.preventDefault();
                window.location.assign(@json($returnUrl));
            });
        </script>
    @endif
</div>
@endsection
