@props(['game'])
<dialog id="game-details" class="club-dialog" aria-labelledby="game-details-title">
    <div class="club-dialog-heading">
        <h2 id="game-details-title">{{ $game->name }}</h2>
        <a class="club-button" href="{{ route('games') }}" aria-label="Закрыть"><x-club-icon name="close" /></a>
    </div>
    @if ($game->image)
        <img class="game-details-cover" src="{{ asset('images/'.$game->image) }}" alt="Обложка {{ $game->name }}">
    @else
        <div class="game-details-cover game-details-placeholder" aria-hidden="true"><x-club-icon name="games" /></div>
    @endif
    <div class="game-details-meta">
        <span>{{ $game->category }}</span>
        <span>{{ $game->state }}</span>
        @if ($game->tag) <span class="booking-badge booking-confirmed">{{ $game->tag }}</span> @endif
        <span>Рейтинг: {{ $game->rating ?: 'пока нет' }}</span>
    </div>
    <p class="club-muted">{{ $game->description ?: 'Описание пока не добавлено.' }}</p>
    @if ($game->bookingPlatforms())
        <form class="club-form" action="{{ route('booking') }}" method="get">
            <input type="hidden" name="game_id" value="{{ $game->id }}">
            <x-booking-options :platforms="$game->bookingPlatforms()" />
            <button type="submit" class="club-button club-button-primary">Забронировать игру</button>
        </form>
    @else
        <p class="club-muted">Онлайн-бронирование для этих платформ пока недоступно.</p>
    @endif
</dialog>
<script>
    const gameDetails = document.getElementById('game-details');
    gameDetails.showModal();
    gameDetails.addEventListener('cancel', (event) => {
        event.preventDefault();
        window.location.assign(@json(route('games')));
    });
</script>
