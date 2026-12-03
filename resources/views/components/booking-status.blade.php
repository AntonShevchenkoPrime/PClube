@props(['booking'])
<span class="booking-badge booking-{{ $booking->status }}">{{ \App\Models\Booking::STATUSES[$booking->status] }}</span>
