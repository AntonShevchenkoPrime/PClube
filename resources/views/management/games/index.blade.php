@extends('layouts.app')

@section('content')
<x-management-shell tab="games">
    <section class="club-panel">
        <div class="club-panel-heading">
            <div><h2>Управление играми</h2><p class="club-muted">Каталог и доступность игр</p></div>
            <a class="club-button club-button-primary" href="{{ route('management.games.create') }}">Добавить игру <x-club-icon name="plus" /></a>
        </div>
        <ul class="club-game-list">
            @forelse ($games as $game)
                <li class="club-game-row">
                    <div class="club-game-label">
                        <span class="club-game-icon"><x-club-icon name="games" /></span>
                        <div><strong>{{ $game->name }}</strong><p class="club-muted">{{ $game->category }}</p></div>
                    </div>
                    <div class="club-actions">
                        <form method="post" action="{{ route('management.games.visibility', $game) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_visible" value="{{ $game->is_visible ? 0 : 1 }}">
                            <button class="club-button" aria-label="Видимость игры {{ $game->name }}" aria-pressed="{{ $game->is_visible ? 'true' : 'false' }}">
                                <span class="club-switch" aria-hidden="true"></span> {{ $game->is_visible ? 'Доступна' : 'Скрыта' }}
                            </button>
                        </form>
                        <a class="club-button" href="{{ route('management.games.edit', $game) }}" aria-label="Изменить {{ $game->name }}" title="Изменить"><x-club-icon name="edit" /></a>
                        <button class="club-button club-button-danger" type="button" data-delete-url="{{ route('management.games.destroy', $game) }}" data-game-name="{{ $game->name }}" aria-label="Удалить {{ $game->name }}" title="Удалить"><x-club-icon name="close" /></button>
                    </div>
                </li>
            @empty
                <li class="club-muted">В каталоге пока нет игр.</li>
            @endforelse
        </ul>
    </section>
</x-management-shell>

<dialog id="delete-game-dialog" class="club-dialog" aria-labelledby="delete-game-title">
    <h2 id="delete-game-title">Удалить игру?</h2>
    <p class="club-muted" id="delete-game-name"></p>
    <form class="club-form" method="post" id="delete-game-form">
        @csrf
        @method('DELETE')
        <div class="club-actions">
            <button type="button" class="club-button" onclick="this.closest('dialog').close()" autofocus>Отмена</button>
            <button type="submit" class="club-button club-button-danger">Удалить игру</button>
        </div>
    </form>
</dialog>
<script>
    const deleteGameDialog = document.getElementById('delete-game-dialog');
    document.querySelectorAll('[data-delete-url]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById('delete-game-form').action = button.dataset.deleteUrl;
            document.getElementById('delete-game-name').textContent = button.dataset.gameName;
            deleteGameDialog.showModal();
        });
    });
</script>
@endsection
