<section class="club-panel member-settings" aria-label="Настройки профиля">
    <x-profile-photo-form :user="$user" />
    <form class="club-form" method="post" action="{{ route('cabinet.profile.update') }}">
        @csrf
        @method('PATCH')
        <div class="member-fields">
            <label>Имя<input name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required></label>
            <label>Электронная почта<input type="email" value="{{ $user->email }}" autocomplete="email" readonly aria-describedby="member-email-note"><span class="club-muted" id="member-email-note">Адрес для входа можно изменить ниже.</span></label>
            <label>Телефон<input type="tel" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" maxlength="32"></label>
            <label>Город<input name="city" value="{{ old('city', $user->city) }}" autocomplete="address-level2" maxlength="100"></label>
            <label>Любимая игра
                <select name="favorite_game_id">
                    <option value="">Определять по игровому времени</option>
                    @foreach ($games as $game)
                        <option value="{{ $game->id }}" @selected((int) old('favorite_game_id', $user->favorite_game_id) === $game->id)>{{ $game->name }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="member-save"><button class="club-button club-button-primary" type="submit">Сохранить изменения</button></div>
    </form>
    <details class="member-email-change" @if ($errors->has('new_email')) open @endif>
        <summary>Изменить электронную почту</summary>
        <form class="club-form" method="post" action="{{ route('cabinet.email.request') }}">
            @csrf
            <label>Новый адрес<input name="new_email" type="email" autocomplete="email" value="{{ old('new_email') }}" maxlength="254" required></label>
            @error('new_email') <p class="club-error" role="alert">{{ $message }}</p> @enderror
            <div><button class="club-button" type="submit">Отправить ссылку подтверждения</button></div>
        </form>
    </details>
</section>
