@props(['notifications', 'preview' => false])
<ul class="member-notification-list">
    @forelse ($notifications as $notification)
        <li class="member-notification">
            <span class="member-notification-icon {{ $notification->kind === 'confirmed' ? 'member-confirmed' : '' }}">
                <x-club-icon name="bell" />
            </span>
            <div class="member-notification-text">
                <strong>{{ $notification->message }}</strong>
                <time datetime="{{ $notification->created_at->toAtomString() }}">{{ $notification->created_at->locale('ru')->diffForHumans() }}</time>
            </div>
            @unless ($preview)
                @if ($notification->canBeDeletedBy(auth()->user()))
                    <form method="post" action="{{ route('cabinet.notifications.destroy', $notification) }}">
                        @csrf
                        @method('DELETE')
                        <button class="club-button member-delete" type="submit" aria-label="Удалить: {{ $notification->message }}" title="Удалить уведомление">
                            <x-club-icon name="close" /> Удалить
                        </button>
                    </form>
                @else
                    <span class="member-notification-lock">Удаление после 5 часов</span>
                @endif
            @endunless
        </li>
    @empty
        <li class="member-empty club-muted">Уведомлений пока нет.</li>
    @endforelse
</ul>
