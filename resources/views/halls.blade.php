@extends('layouts.app')

@section('content')
<div class="hall-center">
    <header class="hall-header">
        <div>
            <p class="club-brand">Пространство для вашей игры</p>
            <h1 class="club-title">Залы PClube<span>.</span></h1>
        </div>
        <p class="club-muted">{{ config('halls.address') }}</p>
    </header>

    <form class="club-panel club-form hall-filters" method="get" action="{{ route('halls') }}">
        <label>Платформа
            <select name="platform" onchange="this.form.requestSubmit()">
                @foreach ($platforms as $key => $option)
                    <option value="{{ $key }}" @selected($key === $platform)>{{ $option['label'] }}</option>
                @endforeach
            </select>
        </label>
        <label>Тип зала
            <select name="type" onchange="this.form.requestSubmit()">
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($key === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Начало сеанса
            <input type="datetime-local" name="starts_at" value="{{ $query['starts_at'] }}" step="1800" min="{{ $earliestDay }}" required>
        </label>
        <label>Длительность
            <select name="duration">
                @foreach (config('booking.durations') as $minutes => $label)
                    <option value="{{ $minutes }}" @selected($query['duration'] === $minutes)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="club-button">Показать места</button>
    </form>

    <section aria-labelledby="hall-name">
        <div class="hall-room-heading">
            <div>
                <div class="club-actions"><h2 id="hall-name">{{ $name }}</h2><span class="hall-type">{{ $type === 'vip' ? 'VIP' : 'Standard' }}</span></div>
                <p class="club-muted">{{ $types[$type] }} · Мест: {{ count($states) }}</p>
            </div>
            <div class="hall-price"><strong>{{ $hourly }} ₽</strong> <span class="club-muted">/ час</span></div>
        </div>

        @include('components.hall-panel', ['planRoute' => 'halls'])
    </section>
</div>
@endsection
