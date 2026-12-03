@props(['values', 'links' => []])
<div class="club-metrics booking-metrics">
    @foreach ($values as $label => $value)
        @if (isset($links[$label]))
            <a class="club-panel club-metric club-metric-link" href="{{ $links[$label] }}"><span class="club-muted">{{ $label }}</span><strong>{{ $value }}</strong></a>
        @else
            <div class="club-panel club-metric"><span class="club-muted">{{ $label }}</span><strong>{{ $value }}</strong></div>
        @endif
    @endforeach
</div>
