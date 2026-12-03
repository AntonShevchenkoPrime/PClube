@props(['user'])
<form id="profile-photo" class="member-photo-form" method="post" enctype="multipart/form-data" action="{{ route('cabinet.avatar.update') }}">
    @csrf
    <div class="member-avatar"><x-profile-avatar :user="$user" /></div>
    <div class="member-photo-text">
        <strong>Фотография профиля</strong>
        <p class="club-muted" id="member-photo-description">JPG или PNG, до 2 МБ</p>
    </div>
    <button class="club-button member-photo-button" type="button" data-avatar-picker aria-describedby="member-photo-description" hidden>Загрузить фото</button>
    <input type="file" name="avatar" class="club-file" accept="image/jpeg,image/png" aria-label="Выбрать фотографию" aria-describedby="member-photo-description" required>
    <noscript><button class="club-button" type="submit">Сохранить фото</button></noscript>
    @error('avatar') <p class="club-error" role="alert">{{ $message }}</p> @enderror
</form>
<script>
    (() => {
        const form = document.getElementById('profile-photo');
        const input = form.querySelector('[name="avatar"]');
        const button = form.querySelector('[data-avatar-picker]');
        input.hidden = true;
        button.hidden = false;
        button.addEventListener('click', () => input.click());
        input.addEventListener('change', () => {
            if (!input.files.length) return;
            button.textContent = 'Загружается…';
            button.disabled = true;
            form.requestSubmit();
        });
        window.addEventListener('pageshow', () => {
            button.textContent = 'Загрузить фото';
            button.disabled = false;
            input.value = '';
        });
    })();
</script>
