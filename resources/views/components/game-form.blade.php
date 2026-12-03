@props(['game', 'catalog' => false])
<form class="club-form" method="post" enctype="multipart/form-data"
    action="{{ $game->exists ? route('management.games.update', $game) : route('management.games.store') }}">
    @csrf
    @if ($game->exists) @method('PUT') @endif
    @if ($catalog) <input type="hidden" name="return_to" value="catalog"> @endif

    @if ($errors->any())
        <p class="club-error" role="alert">{{ $errors->first() }}</p>
    @endif
    <div class="club-form-grid">
        <label>Название <input name="name" value="{{ old('name', $game->name) }}" maxlength="255" required autofocus></label>
        <label>Платформы <input name="category" value="{{ old('category', $game->category) }}" placeholder="PC, PS5, VR" maxlength="255" required></label>
        <label>Состояние <input name="state" value="{{ old('state', $game->state ?? 'Установлено') }}" maxlength="255" required></label>
        <label>Метка <input name="tag" value="{{ old('tag', $game->tag) }}" maxlength="255"></label>
    </div>
    <label>Рейтинг <input name="rating" value="{{ old('rating', $game->rating) }}" maxlength="255"></label>
    <label>Описание <textarea name="description" maxlength="255">{{ old('description', $game->description) }}</textarea></label>
    <label>Обложка <input class="club-file" type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <span class="club-muted">JPG, PNG или WebP, до 2 МБ.</span>
    </label>
    <input type="hidden" name="is_visible" value="0">
    <label class="club-check"><input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $game->is_visible))> Показывать игру в каталоге</label>
    <div class="club-actions">
        <button class="club-button club-button-primary" type="submit">{{ $game->exists ? 'Сохранить изменения' : 'Добавить игру' }}</button>
        <a class="club-button" href="{{ route($catalog ? 'games' : 'management.games.index') }}">Отмена</a>
    </div>
</form>
