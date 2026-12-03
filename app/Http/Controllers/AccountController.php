<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $email = Str::lower(trim($request->validate(['email' => 'required|string|email|max:254'])['email']));
        $request->session()->forget('account');
        $user = User::findByEmail($email);

        if (User::staffRoleFor($email) && $user?->staff_password_set_at) {
            $request->session()->put('account', ['email' => $email, 'step' => 'password']);
        } else {
            $request->session()->put('account', ['email' => $email, 'step' => null]);
            $this->sendCode($request, $email);
        }

        return to_route('login');
    }

    public function resend(Request $request): RedirectResponse
    {
        $this->sendCode($request, $this->emailFor($request, 'code'));

        return to_route('login');
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $this->emailFor($request, 'code');
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        $challenge = $request->session()->get('account.challenge');

        if (! $challenge || $challenge['expires'] <= now()->timestamp || $challenge['attempts'] >= 5) {
            $this->fail('Запросите новый код.');
        }

        $request->session()->increment('account.challenge.attempts');

        if (! hash_equals($challenge['hash'], $this->codeHash($email, $code))) {
            $this->fail('Неверный код.');
        }

        $request->session()->forget('account.challenge');

        if (User::staffRoleFor($email)) {
            if (User::findByEmail($email)?->staff_password_set_at) {
                $request->session()->put('account.step', 'password');
            } else {
                $request->session()->put('account.step', 'setup');
                $request->session()->put('account.setup_until', now()->addMinutes(10)->timestamp);
            }

            return to_route('login');
        }

        return $this->signIn($request, User::verifiedAccount($email));
    }

    public function password(Request $request): RedirectResponse
    {
        $email = $this->emailFor($request, 'password');
        $password = $request->validate(['password' => 'required|string|max:72'])['password'];
        $key = 'staff-password:'.hash('sha256', $email);
        $user = User::findByEmail($email);

        if (RateLimiter::tooManyAttempts($key, 8)) {
            $this->fail('Слишком много попыток. Попробуйте через минуту.');
        }

        RateLimiter::hit($key, 60);

        if (! User::staffRoleFor($email) || ! $user?->staff_password_set_at || strlen($password) > 72 || str_contains($password, chr(0)) || ! Hash::check($password, $user->password)) {
            $this->fail('Неверный пароль.');
        }

        RateLimiter::clear($key);

        return $this->signIn($request, $user, true);
    }

    public function setup(Request $request): RedirectResponse
    {
        $email = $this->emailFor($request, 'setup');

        if (! User::staffRoleFor($email) || $request->session()->get('account.setup_until', 0) <= now()->timestamp) {
            $request->session()->forget('account');
            $this->fail('Подтвердите почту заново.');
        }

        $password = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed', function ($attribute, $value, $fail) {
                if (str_contains($value, chr(0))) {
                    $fail('Пароль содержит недопустимый символ.');
                } elseif (strlen($value) > 72) {
                    $fail('Пароль должен занимать не более 72 байт.');
                }
            }],
        ])['password'];
        $user = User::verifiedAccount($email);

        $updated = User::whereKey($user->id)->whereNull('staff_password_set_at')->update([
            'password' => Hash::make($password),
            'staff_password_set_at' => now(),
        ]);

        if (! $updated) {
            $request->session()->put('account.step', 'password');
            $this->fail('Пароль уже создан. Введите его для входа.');
        }

        return $this->signIn($request, $user->refresh(), true);
    }

    public function oauth(Request $request, string $provider): RedirectResponse
    {
        $credentials = $this->oauthCredentials($provider);
        $state = Str::random(48);
        $verifier = Str::random(64);
        $redirectUri = route("account.{$provider}.callback");
        $request->session()->put("oauth_login.{$provider}", [
            'state' => $state,
            'verifier' => $verifier,
            'redirect_uri' => $redirectUri,
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        $mailru = $provider === 'mailru';
        $endpoint = $mailru ? 'https://oauth.mail.ru/login' : 'https://accounts.google.com/o/oauth2/v2/auth';

        return redirect()->away($endpoint.'?'.http_build_query([
            'client_id' => $credentials['client_id'],
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $mailru ? 'userinfo' : 'openid email',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986));
    }

    public function oauthCallback(Request $request, string $provider): RedirectResponse
    {
        $credentials = $this->oauthCredentials($provider);
        $flow = $request->session()->pull("oauth_login.{$provider}");
        $state = $request->query('state');
        $code = $request->query('code');

        if (! $flow || $flow['expires'] <= now()->timestamp || ! is_string($state)
            || ! hash_equals($flow['state'], $state) || ! is_string($code) || $code === '') {
            $this->fail('Вход через внешний сервис не завершён. Начните заново.');
        }

        $mailru = $provider === 'mailru';
        $parameters = [
            'redirect_uri' => $flow['redirect_uri'],
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $flow['verifier'],
        ];

        try {
            $client = Http::asForm()->timeout(10)->withoutRedirecting();
            $token = $mailru
                ? $client->withBasicAuth($credentials['client_id'], $credentials['client_secret'])
                    ->post('https://oauth.mail.ru/token', $parameters)
                : $client->post('https://oauth2.googleapis.com/token', $parameters + $credentials);

            $accessToken = $token->json('access_token');

            if (! $token->successful() || ! is_string($accessToken) || $accessToken === '') {
                $this->fail('Сервис не подтвердил вход. Попробуйте ещё раз.');
            }

            $client = Http::withToken($accessToken)->timeout(10)->withoutRedirecting();
            $profile = $mailru
                ? $client->post('https://oauth.mail.ru/api/v1/oidc/userinfo')
                : $client->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException) {
            $this->fail('Не удалось связаться с сервисом входа. Попробуйте ещё раз.');
        }

        $email = $profile->json('email');
        if (! $profile->successful() || $profile->json('email_verified') !== true
            || ! is_string($email) || strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Выберите учётную запись с подтверждённой электронной почтой.');
        }

        $email = Str::lower($email);
        if (User::staffRoleFor($email)) {
            $this->fail('Для учётной записи сотрудника введите почту в форме PClube.');
        }

        $domains = $mailru ? ['@mail.ru', '@inbox.ru', '@list.ru', '@bk.ru', '@internet.ru', '@mail.ua'] : ['@gmail.com'];
        if (! Str::endsWith($email, $domains)) {
            $this->fail('Для этого адреса войдите по коду из письма.');
        }

        return $this->signIn($request, User::verifiedAccount($email));
    }

    /** @return array{client_id: string, client_secret: string} */
    private function oauthCredentials(string $provider): array
    {
        $credentials = config("services.{$provider}");

        if (empty($credentials['client_id']) || empty($credentials['client_secret'])) {
            $this->fail('Этот способ входа ещё не подключён. Введите электронную почту.');
        }

        return $credentials;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('start');
    }

    private function sendCode(Request $request, string $email): void
    {
        $mailer = config('mail.default');
        $smtp = config('mail.mailers.smtp');

        if (in_array($mailer, ['log', 'array'], true) && ! app()->environment('testing')) {
            $this->fail('Письмо не отправлено. Почтовый сервис PC Club ещё не настроен.');
        }

        if ($mailer === 'smtp' && $smtp['host'] === 'smtp.gmail.com' && ! $smtp['url']
            && (! $smtp['username'] || ! $smtp['password'])) {
            $this->fail('Письмо не отправлено. SMTP-аккаунт PC Club ещё не подключён.');
        }

        $key = 'account-code:'.hash('sha256', $email);

        $resendAt = now()->addMinute()->timestamp;
        if (! Cache::add($key, $resendAt, 60)) {
            $request->session()->put('account.resend_at', Cache::get($key, $resendAt));
            $this->fail('Повторно запросить код можно через минуту.');
        }

        $code = (string) random_int(100000, 999999);

        try {
            $sent = Mail::raw("Код подтверждения PC Club: {$code}. Он действует 10 минут.", function ($message) use ($email) {
                $message->to($email)->subject('Код подтверждения PC Club');
            });
        } catch (TransportExceptionInterface) {
            $this->fail('Не удалось отправить письмо. Повторите попытку через минуту.');
        }

        if (! $sent) {
            $this->fail('Письмо не отправлено. Попробуйте ещё раз через минуту.');
        }

        $request->session()->put('account.step', 'code');
        $request->session()->put('account.challenge', [
            'hash' => $this->codeHash($email, $code),
            'expires' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ]);
        $request->session()->put('account.resend_at', $resendAt);
    }

    private function codeHash(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, config('app.key'));
    }

    private function emailFor(Request $request, string $step): string
    {
        if ($request->session()->get('account.step') !== $step) {
            $this->fail('Начните с ввода электронной почты.');
        }

        return $request->session()->get('account.email');
    }

    private function signIn(Request $request, User $user, bool $staffAuthenticated = false): RedirectResponse
    {
        Auth::login($user);
        $request->session()->forget(['account', 'oauth_login', 'staff_access_key']);
        if ($staffAuthenticated) {
            $accessKey = DB::table('staff_invites')->where('email', strtolower($user->email))->value('session_key');
            if ($accessKey) {
                $request->session()->put('staff_access_key', $accessKey);
            }
        }
        $request->session()->regenerate();

        return redirect()->intended(route('cabinet'));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['account' => $message])->redirectTo(route('login'));
    }
}
