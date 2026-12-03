<section class="club-panel">
    <div class="club-panel-heading"><h2>Пользователи и сотрудники</h2></div>
    <nav class="club-tabs operation-tabs" aria-label="Список пользователей">
        <a href="{{ route('management', ['tab' => 'users', 'people' => 'users']) }}" @if ($people === 'users') aria-current="page" @endif>Пользователи</a>
        <a href="{{ route('management', ['tab' => 'users', 'people' => 'staff']) }}" @if ($people === 'staff') aria-current="page" @endif>Сотрудники</a>
    </nav>
</section>
@if ($people === 'staff')
    @if (auth()->user()->staffRole() === 'admin')
        <section class="club-panel operations-panel">
            <h2>Пригласить сотрудника</h2>
            <form class="club-form operation-form" method="post" action="{{ route('management.staff.invite') }}">
                @csrf
                <label>Электронная почта<input type="email" name="email" value="{{ old('email') }}" maxlength="254" required></label>
                <label>Роль<select name="role"><option value="manager" @selected(old('role') === 'manager')>Менеджер</option><option value="admin" @selected(old('role') === 'admin')>Администратор</option></select></label>
                <button class="club-button club-button-primary" type="submit">Отправить приглашение</button>
            </form>
        </section>
    @endif
    <section class="club-panel operations-panel" id="staff-roster" data-live-section>
        <h2>Сотрудники</h2>
        <div class="club-table-wrap"><table class="club-table booking-table">
            <thead><tr><th>Сотрудник</th><th>Роль</th><th>Статус доступа</th></tr></thead>
            <tbody>
                @foreach ($roster as $email => $role)
                    @php($account = $staffAccounts->get($email))
                    <tr>
                        <td><div class="staff-avatar-cell">
                            @if ($account?->avatar_path)
                                <img class="staff-avatar-small" src="{{ route('management.staff.avatar', $account) }}" alt="">
                            @else
                                <span class="staff-avatar-small staff-avatar-fallback" aria-label="Фото не загружено"><x-club-icon name="users" /></span>
                            @endif
                            <div><strong>{{ $account?->name ?? $email }}</strong>@if($account)<small>{{ $email }}</small>@endif</div>
                        </div></td>
                        <td>{{ $role === 'admin' ? 'Администратор' : 'Менеджер' }}</td>
                        <td><span class="booking-badge {{ $account?->staff_password_set_at ? 'booking-confirmed' : 'booking-pending' }}">{{ $account?->staff_password_set_at ? 'Активирован' : 'Ожидает активации' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
@else
    <section class="club-panel operations-panel" id="user-roster" data-live-section>
        <h2>Пользователи</h2>
        <div class="club-table-wrap"><table class="club-table booking-table">
            <thead><tr><th>Имя</th><th>Электронная почта</th>@if (auth()->user()->staffRole() === 'admin')<th>Действия</th>@endif</tr></thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr><td>{{ $account->name }}</td><td>{{ $account->email }}</td>
                        @if (auth()->user()->staffRole() === 'admin')<td><a class="club-button" href="{{ route('management.member-notifications', $account) }}">Уведомления</a></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="3" class="club-muted">Пользователей пока нет.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <x-club-pages :pages="$accounts" />
    </section>
@endif
