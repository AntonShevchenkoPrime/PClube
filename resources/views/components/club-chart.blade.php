@props(['series', 'suffix' => '', 'accent' => false])
@php($highest = max(0.001, (float) $series->max()))
@if ($series->sum() === 0)
    <p class="club-muted club-chart-empty">За этот период данных пока нет.</p>
@else
    <div class="club-chart {{ $accent ? 'club-chart-accent' : '' }}" role="img" aria-label="{{ $series->map(fn ($value, $label) => $label.': '.$value.$suffix)->implode(', ') }}">
        @foreach ($series as $label => $value)
            <div class="club-bar-column" aria-hidden="true" title="{{ $label }} · {{ $value }}{{ $suffix }}">
                <span class="club-bar-track"><span class="club-bar {{ (float) $value === $highest ? 'club-bar-peak' : '' }}" style="--bar-height: {{ max(2, 100 * $value / $highest) }}%"></span></span>
                <small>{{ $label }}</small>
            </div>
        @endforeach
    </div>
@endif
