@php
    $register = request('mode') === 'register';
    $step = request()->has('mode') ? null : session('account.step');
@endphp
<dialog id="profile-modal" class="profile-modal" aria-labelledby="profile-title">
    <div class="profile-grid">
        <aside class="profile-intro">
            <span class="profile-logo" aria-hidden="true">P</span>
            <div><small>PCLUBE ID</small><p>Одна учётная запись — все возможности клуба.</p></div>
        </aside>
        <section class="profile-panel">
            <a class="profile-close" href="{{ route('start') }}" aria-label="Закрыть"
                @unless(request()->routeIs('login')) onclick="event.preventDefault(); this.closest('dialog').close();" @endunless>×</a>
            <h1 id="profile-title">{{ $register || $step === 'setup' ? 'Регистрация в PClube' : 'Войти в PClube' }}</h1>

            @if ($errors->any())
                <p class="profile-error" role="alert">{{ $errors->first() }}</p>
            @endif

            @if (!$step)
                <nav class="profile-tabs" aria-label="Авторизация">
                    <a href="{{ route('login', ['mode' => 'login']) }}" @if (!$register) aria-current="page" @endif>Вход</a>
                    <a href="{{ route('login', ['mode' => 'register']) }}" @if ($register) aria-current="page" @endif>Регистрация</a>
                </nav>
                <form method="post" action="{{ route('account.start') }}">
                    @csrf
                    <label for="profile-email">Электронная почта</label>
                    <input id="profile-email" name="email" type="email" value="{{ old('email', session('account.email')) }}" autocomplete="email" maxlength="254" placeholder="name@example.ru" required>
                    <button class="profile-submit">Продолжить</button>
                </form>

                @foreach (['google' => 'Google (Gmail)', 'mailru' => 'Mail.ru'] as $provider => $label)
                    @if (config("services.{$provider}.client_id") && config("services.{$provider}.client_secret"))
                        <a class="profile-secondary" href="{{ route("account.{$provider}") }}">Войти через {{ $label }}</a>
                    @else
                        <button class="profile-secondary" type="button" disabled>Войти через {{ $label }} · не подключено</button>
                    @endif
                @endforeach
            @else
                <p class="profile-email">{{ session('account.email') }}</p>

                @if ($step === 'code')
                    <form method="post" action="{{ route('account.verify') }}">
                        @csrf
                        <p class="profile-code-hint" id="profile-code-hint">Мы отправили письмо на указанную почту. Введите шестизначный код из письма, чтобы войти. Если письмо не пришло, проверьте папку «Спам» или запросите новый код.</p>
                        <label for="profile-code">Код подтверждения</label>
                        <input id="profile-code" name="code" aria-describedby="profile-code-hint" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
                        <button class="profile-submit">Подтвердить код</button>
                    </form>
                    <form method="post" action="{{ route('account.resend') }}">
                        @csrf
                        <button class="profile-secondary" id="profile-resend" data-until="{{ session('account.resend_at', 0) }}">Отправить код повторно</button>
                    </form>
                @else
                    <form method="post" action="{{ route($step === 'setup' ? 'account.setup' : 'account.password') }}">
                        @csrf
                        <label for="profile-password">{{ $step === 'setup' ? 'Создайте пароль (минимум 12 символов)' : 'Пароль' }}</label>
                        <input id="profile-password" name="password" type="password" autocomplete="{{ $step === 'setup' ? 'new-password' : 'current-password' }}" required autofocus @if ($step === 'setup') minlength="12" @endif maxlength="72">
                        @if ($step === 'setup')
                            <label for="profile-confirmation">Повторите пароль</label>
                            <input id="profile-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                        @endif
                        <button class="profile-submit">{{ $step === 'setup' ? 'Создать пароль и войти' : 'Войти' }}</button>
                    </form>
                @endif

                <a class="profile-change" href="{{ route('login', ['mode' => 'login']) }}">Ввести другую почту</a>
            @endif
        </section>
    </div>
</dialog>

<style>
    .profile-modal { inset: 0; margin: auto; width: min(850px, calc(100% - 32px)); max-height: calc(100% - 32px); padding: 0; border: 1px solid #2b3034; border-radius: 20px; background: #121519; color: #f5f6f7; }
    .profile-modal::backdrop { background: #000c; backdrop-filter: blur(6px); }
    .profile-grid { display: grid; grid-template-columns: minmax(0, 37fr) minmax(0, 63fr); }
    .profile-intro, .profile-panel { padding: clamp(24px, 5vw, 42px); min-width: 0; }
    .profile-intro { display: flex; flex-direction: column; justify-content: space-between; gap: 48px; background: radial-gradient(ellipse at top left, #354817, transparent 75%), #101413; }
    .profile-intro p { margin: 12px 0 0; font-size: clamp(22px, 3vw, 32px); font-weight: 800; line-height: 1.15; }
    .profile-intro small { color: #c1ff32; font-weight: 800; letter-spacing: .12em; }
    .profile-logo { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 10px 4px; background: #c1ff32; color: #121519; font-size: 25px; font-weight: 900; }
    .profile-panel { position: relative; }
    .profile-panel h1 { margin: 0 36px 22px 0; font-size: clamp(23px, 3vw, 30px); line-height: 1.2; }
    .profile-close { position: absolute; top: 16px; right: 16px; display: grid; place-items: center; width: 34px; height: 34px; border: 1px solid #34393d; border-radius: 10px; font-size: 23px; color: #d3d9de; text-decoration: none; }
    .profile-tabs { display: flex; gap: 22px; border-bottom: 1px solid #33383c; margin-bottom: 18px; }
    .profile-tabs a { padding-bottom: 10px; color: #b6bcc3; text-decoration: none; }
    .profile-tabs a[aria-current] { color: #c1ff32; border-bottom: 2px solid currentColor; }
    .profile-panel label { display: block; margin: 14px 0 6px; color: #c0c6ce; font-size: 14px; }
    .profile-panel input, .profile-submit, .profile-secondary { width: 100%; box-sizing: border-box; border-radius: 10px; padding: 12px; font: inherit; }
    .profile-panel input { border: 1px solid #3b4146; background: #0e1114; color: #fff; }
    .profile-panel :focus-visible { outline: 2px solid #c1ff32; outline-offset: 3px; }
    .profile-submit, .profile-secondary { display: block; margin-top: 14px; text-align: center; font-weight: 700; cursor: pointer; text-decoration: none; }
    .profile-submit { border: 0; background: #c1ff32; color: #121519; }
    .profile-secondary { border: 1px solid #40464c; background: transparent; color: #f5f6f7; }
    .profile-secondary:disabled { color: #a0a8b0; cursor: default; }
    .profile-change { display: inline-block; margin-top: 16px; color: #c1ff32; }
    .profile-code-hint { color: #b7c0c8; font-size: 14px; line-height: 1.55; margin: 8px 0 16px; }
    .profile-email { color: #c0c6ce; overflow-wrap: anywhere; }
    .profile-error { color: #ffb1ad; }
    @media (max-width: 640px) {
        .profile-grid { grid-template-columns: minmax(0, 1fr); }
        .profile-intro { display: none; }
    }
</style>

<script>
    const profileDialog = document.getElementById('profile-modal');
    function openProfileModal() {
        if (!profileDialog.open) profileDialog.showModal();
    }

    @if (request()->routeIs('login') || $errors->has('email'))
        openProfileModal();
    @endif

    @if (request()->routeIs('login'))
        profileDialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            window.location.assign(@json(route('start')));
        });
    @endif

    const resendButton = document.getElementById('profile-resend');
    if (resendButton) {
        const updateResend = () => {
            const seconds = Math.max(0, Number(resendButton.dataset.until) - Math.floor(Date.now() / 1000));
            resendButton.disabled = seconds > 0;
            resendButton.textContent = seconds ? 'Отправить повторно через ' + seconds + ' сек.' : 'Отправить код повторно';
        };
        updateResend();
        const timer = setInterval(() => {
            updateResend();
            if (!resendButton.disabled) clearInterval(timer);
        }, 1000);
    }
</script>
