@php
    $customerBookings = \App\Models\Booking::whereNotNull('user_id');
    $pending = (clone $customerBookings)->where('status', 'pending')->count();
    $recent = $customerBookings->latest('id')->limit(5)->get();
@endphp
<button type="button" id="staff-booking-bell" class="action-btn" title="Бронирования клиентов" aria-label="Бронирования клиентов{{ $pending ? ': ожидают '.$pending : '' }}"
    onclick="document.getElementById('staff-booking-preview').showModal()">
    <x-club-icon name="bell" />
    @if ($pending) <span class="badge-count" aria-hidden="true">{{ $pending }}</span> @endif
</button>
<dialog id="staff-booking-preview" class="club-dialog" aria-labelledby="staff-booking-preview-title">
    <div class="club-dialog-heading">
        <h2 id="staff-booking-preview-title">Бронирования клиентов</h2>
        <form method="dialog"><button class="club-button" aria-label="Закрыть"><x-club-icon name="close" /></button></form>
    </div>
    <div id="staff-booking-recent"><x-staff-booking-feed :bookings="$recent" /></div>
    <a class="club-button" href="{{ route('management', ['tab' => 'bookings', 'status' => 'pending']) }}">Брони, ожидающие подтверждения</a>
</dialog>

@once
    @push('club-scripts')
        <script>
            (() => {
                const bell = document.getElementById('staff-booking-bell');
                const recent = document.getElementById('staff-booking-recent');
                let polling = false;
                const refresh = async () => {
                    if (polling || document.hidden) return;
                    polling = true;
                    try {
                        const response = await fetch(@json(route('management.bookings.notifications')), { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-PClube-Live': '1' } });
                        if (!response.ok || response.redirected) return;
                        const updated = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const updatedBell = updated.getElementById('staff-booking-bell');
                        const updatedRecent = updated.getElementById('staff-booking-recent');
                        if (!updatedBell || !updatedRecent) return;
                        bell.setAttribute('aria-label', updatedBell.getAttribute('aria-label'));
                        bell.querySelector('.badge-count')?.remove();
                        const badge = updatedBell.querySelector('.badge-count');
                        if (badge) bell.append(badge);
                        recent.replaceChildren(...updatedRecent.children);
                    } catch {
                        // The last loaded notifications remain available while offline.
                    } finally {
                        polling = false;
                    }
                };
                bell.addEventListener('click', refresh);
                window.setInterval(refresh, 8000);
            })();
        </script>
    @endpush
@endonce
