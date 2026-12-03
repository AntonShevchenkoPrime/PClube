<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    public function test_guest_can_register_by_email_and_cannot_manage_club(): void
    {
        $email = 'player@example.org';
        $this->get(route('login'))->assertOk()->assertSee('Электронная почта');
        $this->get(route('management'))->assertRedirect(route('login'));
        $this->post(route('account.start'), ['email' => $email])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('account.resend'))->assertSessionHasErrors('account');

        $this->travel(61)->seconds();
        $this->post(route('account.resend'))->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $messages = Mail::getSymfonyTransport()->messages();
        $this->assertCount(2, $messages);
        $message = $messages->last()->getOriginalMessage();
        $this->assertSame('PC Club', $message->getFrom()[0]->getName());
        $this->assertSame('Код подтверждения PC Club', $message->getSubject());
        $this->assertSame($email, $message->getTo()[0]->getAddress());

        $code = $this->latestCode();
        $this->post(route('account.verify'), ['code' => $code === '111111' ? '222222' : '111111'])
            ->assertSessionHasErrors('account');
        $this->post(route('account.verify'), ['code' => $code])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs(User::whereEmail($email)->firstOrFail());
        $this->get(route('cabinet'))->assertOk()->assertSee($email);
        $this->get(route('management.games.index'))->assertForbidden();
        $this->post(route('account.logout'))->assertRedirect(route('start'));
        Auth::forgetGuards();
        $this->post(route('account.verify'), ['code' => $code])->assertSessionHasErrors('account');
        $this->assertGuest();
    }

    #[DataProvider('staffAccounts')]
    public function test_staff_verifies_mail_before_creating_password_and_then_signs_in_with_password(string $email, string $role): void
    {
        $password = 'test-password-123';
        $credentials = ['password' => $password, 'password_confirmation' => $password];

        $this->post(route('account.start'), ['email' => strtoupper($email)])->assertSessionHas('account.step', 'code');
        $this->post(route('account.setup'), $credentials)->assertSessionHasErrors('account');
        $this->post(route('account.verify'), ['code' => $this->latestCode()])->assertSessionHas('account.step', 'setup');
        $this->assertGuest();
        $this->post(route('account.setup'), $credentials)->assertRedirect(route('cabinet'));
        $this->assertSame($role, Auth::user()->staffRole());
        $this->get(route('management'))->assertOk()->assertSee('Центр управления');

        $this->post(route('account.logout'));
        Auth::forgetGuards();
        $this->post(route('account.start'), ['email' => $email])->assertSessionHas('account.step', 'password');
        $this->post(route('account.password'), ['password' => 'incorrect'])->assertSessionHasErrors('account');
        $this->assertGuest();
        $this->post(route('account.password'), ['password' => $password])->assertRedirect(route('cabinet'));
        $this->assertAuthenticated();
        $this->assertCount(1, Mail::getSymfonyTransport()->messages());
    }

    public static function staffAccounts(): array
    {
        return [
            'administrator' => ['anton.shevchenko.prime@gmail.com', 'admin'],
            'manager' => ['efimsish@gmail.com', 'manager'],
        ];
    }

    public function test_unconfigured_smtp_does_not_show_code_entry(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.url' => null,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
        ]);

        $this->followingRedirects()->post(route('account.start'), ['email' => 'anton.shevchenko.prime@gmail.com'])
            ->assertOk()
            ->assertSee('Письмо не отправлено. SMTP-аккаунт PC Club ещё не подключён.')
            ->assertDontSee('Шестизначный код из письма')
            ->assertSessionMissing('account.challenge');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->post(route('account.start'), ['email' => 'player@example.org']);
        $this->travel(11)->minutes();
        $this->post(route('account.verify'), ['code' => $this->latestCode()])->assertSessionHasErrors('account');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_can_sign_in_gmail_users_but_cannot_sign_in_staff(): void
    {
        config(['services.google.client_id' => 'test-id', 'services.google.client_secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'test-token']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::sequence()
                ->push(['email' => 'anton.shevchenko.prime@gmail.com', 'email_verified' => true])
                ->push(['email' => 'player@gmail.com', 'email_verified' => true]),
        ]);

        $this->get(route('account.google'))->assertRedirect();
        $this->get(route('account.google.callback', ['state' => 'wrong', 'code' => 'test']))
            ->assertSessionHasErrors('account');
        Http::assertNothingSent();

        $this->get(route('account.google'))->assertRedirect();
        $this->completeGoogle()->assertSessionHasErrors('account');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->get(route('account.google'))->assertRedirect();
        $this->completeGoogle()->assertRedirect(route('cabinet'));
        $this->assertAuthenticatedAs(User::whereEmail('player@gmail.com')->firstOrFail());
    }

    public function test_mailru_sign_in_requires_its_own_state_and_verified_mail(): void
    {
        config([
            'services.mailru.client_id' => 'mail-id',
            'services.mailru.client_secret' => 'mail-secret',
            'services.google.client_id' => 'google-id',
            'services.google.client_secret' => 'google-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth.mail.ru/token' => Http::response(['access_token' => 'mail-token']),
            'https://oauth.mail.ru/api/v1/oidc/userinfo' => Http::sequence()
                ->push(['email' => 'player@mail.ru', 'email_verified' => false])
                ->push(['email' => 'efimsish@gmail.com', 'email_verified' => true])
                ->push(['email' => 'player@mail.ru', 'email_verified' => true]),
        ]);

        $this->get(route('account.google'))->assertRedirect();
        $response = $this->get(route('account.mailru'))->assertRedirect();
        $this->assertSame('oauth.mail.ru', parse_url($response->headers->get('Location'), PHP_URL_HOST));
        $this->get(route('account.mailru.callback', ['state' => session('oauth_login.google.state'), 'code' => 'test']))
            ->assertSessionHasErrors('account');
        Http::assertNothingSent();

        $this->completeMailru()->assertSessionHasErrors('account');
        $this->completeMailru()->assertSessionHasErrors('account');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $this->completeMailru()->assertRedirect(route('cabinet'));
        $this->assertAuthenticatedAs(User::whereEmail('player@mail.ru')->firstOrFail());
        Http::assertSent(fn ($request) => $request->url() === 'https://oauth.mail.ru/token'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('mail-id:mail-secret'))
            && strlen($request['code_verifier']) === 64);
    }

    public function test_previous_manager_address_has_no_staff_access(): void
    {
        $user = User::factory()->create([
            'email' => 'shevchenko404net@gmail.com',
            'staff_password_set_at' => now(),
        ]);

        $this->actingAs($user)->get(route('management'))->assertForbidden();
    }

    public function test_unconfigured_social_options_are_visible_but_unavailable(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('Войти через Google (Gmail) · не подключено')
            ->assertSee('Войти через Mail.ru · не подключено');
        $this->get(route('account.mailru'))->assertRedirect(route('login'))->assertSessionHasErrors('account');
    }

    private function completeMailru(): TestResponse
    {
        $this->get(route('account.mailru'))->assertRedirect();

        return $this->get(route('account.mailru.callback', ['state' => session('oauth_login.mailru.state'), 'code' => 'test']));
    }

    private function completeGoogle(): TestResponse
    {
        return $this->get(route('account.google.callback', ['state' => session('oauth_login.google.state'), 'code' => 'test']));
    }

    private function latestCode(): string
    {
        $email = Mail::getSymfonyTransport()->messages()->last()->getOriginalMessage();
        preg_match('/\b[0-9]{6}\b/', $email->getTextBody(), $matches);

        return $matches[0];
    }
}
