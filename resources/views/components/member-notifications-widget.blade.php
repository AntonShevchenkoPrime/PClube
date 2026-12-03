@php($items = \App\Models\MemberNotification::where('user_id', auth()->id())->latest()->orderByDesc('id')->limit(3)->get())
<button id="member-bell-live" data-live-section type="button" class="action-btn member-bell" title="Уведомления" aria-label="Уведомления" onclick="document.getElementById('member-notification-preview').showModal()">
    <x-club-icon name="bell" />
    @if ($items->isNotEmpty()) <span class="member-bell-dot" aria-hidden="true"></span> @endif
</button>
<dialog id="member-notification-preview" class="club-dialog" aria-labelledby="member-notification-title">
    <div class="club-dialog-heading"><h2 id="member-notification-title">Уведомления</h2>
        <form method="dialog"><button class="club-button" aria-label="Закрыть"><x-club-icon name="close" /></button></form>
    </div>
    <div id="member-bell-preview-live" data-live-section><x-member-notification-list :notifications="$items" :preview="true" /></div>
    <a class="club-button" href="{{ route('cabinet', ['tab' => 'notifications']) }}">Все уведомления</a>
</dialog>
