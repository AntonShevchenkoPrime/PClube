@php
    $items = (int) session()->has('booking_cart.seat') + (int) (bool) session('booking_cart.bundle');
@endphp
<a class="action-btn" href="{{ route('cart') }}" title="Корзина" aria-label="Корзина{{ $items ? ': '.$items : '' }}">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>
    </svg>
    @if ($items)<span class="badge-count" aria-hidden="true">{{ $items }}</span>@endif
</a>
